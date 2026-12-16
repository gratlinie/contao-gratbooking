<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\Google;

use Gratlinie\GratBookingBundle\ApiException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Google Calendar API mit einem Dienstkonto: Der Kunde legt im Cloud-Projekt ein Dienstkonto an, lädt dessen
 * JSON-Schlüssel ins Backend und gibt seinen Kalender für die Adresse des Dienstkontos frei („Änderungen an
 * Terminen vornehmen“). Das Zugriffstoken (1 Stunde) entsteht aus einem selbst signierten JWT und wird
 * zwischengespeichert. Einladungen an Gäste verschickt ein Dienstkonto ohne Workspace nicht – brauchen wir nicht,
 * die Bestätigung samt .ics kommt aus dem Notification Center.
 *
 * Alternativ ein verbundenes Google-Konto (OAuth): Statt des Dienstkonto-Schlüssels liegt der JSON-Schlüssel eines
 * OAuth-Clients („Webanwendung“) im selben Feld, ergänzt um das refresh_token aus der Anmeldung. Nur so lassen sich
 * Google-Meet-Links anlegen, ein Dienstkonto ohne Workspace kann das nicht.
 *
 * GRATBOOKING_GOOGLE_URL ersetzt die Basis-URL der API (Tests gegen einen Mock-Server).
 */
class GoogleCalendar
{
    private const BASE = 'https://www.googleapis.com/calendar/v3/';

    private const SCOPE = 'https://www.googleapis.com/auth/calendar';

    private const OAUTH_SCOPE = 'openid email https://www.googleapis.com/auth/calendar.events.owned https://www.googleapis.com/auth/calendar.freebusy';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        #[Autowire('%env(default::GRATBOOKING_GOOGLE_URL)%')]
        private readonly string|null $baseUrl = null,
    ) {
    }

    /**
     * @return array{client_email: string, private_key: string, token_uri: string}
     */
    public static function parseCredentials(string|null $json): array
    {
        $data = json_decode((string) $json, true);

        if (!\is_array($data) || empty($data['client_email']) || empty($data['private_key'])) {
            throw new ApiException('Der Google-Schlüssel ist kein gültiger JSON-Schlüssel eines Dienstkontos oder OAuth-Clients (Webanwendung).');
        }

        return [
            'client_email' => (string) $data['client_email'],
            'private_key' => (string) $data['private_key'],
            'token_uri' => (string) ($data['token_uri'] ?? 'https://oauth2.googleapis.com/token'),
        ];
    }

    /**
     * Schlüssel eines OAuth-Clients, null bei einem Dienstkonto. refresh_token ist leer, solange kein Konto verbunden ist.
     *
     * @return array{client_id: string, client_secret: string, auth_uri: string, token_uri: string, refresh_token: string}|null
     */
    public static function parseClient(string|null $json): array|null
    {
        $data = json_decode((string) $json, true);

        if (!\is_array($data) || empty($data['web']['client_id']) || empty($data['web']['client_secret'])) {
            return null;
        }

        return [
            'client_id' => (string) $data['web']['client_id'],
            'client_secret' => (string) $data['web']['client_secret'],
            'auth_uri' => (string) ($data['web']['auth_uri'] ?? 'https://accounts.google.com/o/oauth2/auth'),
            'token_uri' => (string) ($data['web']['token_uri'] ?? 'https://oauth2.googleapis.com/token'),
            'refresh_token' => (string) ($data['refresh_token'] ?? ''),
        ];
    }

    /**
     * Anmeldeseite von Google, auf der das Konto freigegeben wird.
     */
    public function authUrl(string $credentials, string $redirectUri, string $state): string
    {
        $client = self::parseClient($credentials) ?? throw new ApiException('Im Kalender ist kein OAuth-Client hinterlegt.');

        return $client['auth_uri'].'?'.http_build_query([
            'client_id' => $client['client_id'],
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::OAUTH_SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    /**
     * Tauscht den Code aus der Anmeldung gegen das dauerhafte Token.
     *
     * @return array{credentials: string, email: string} Schlüssel samt refresh_token und Adresse des Kontos
     */
    public function connect(string $credentials, string $redirectUri, string $code): array
    {
        $client = self::parseClient($credentials) ?? throw new ApiException('Im Kalender ist kein OAuth-Client hinterlegt.');
        $data = $this->fetchToken($client['token_uri'], [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $client['client_id'],
            'client_secret' => $client['client_secret'],
            'redirect_uri' => $redirectUri,
        ]);

        if (empty($data['refresh_token'])) {
            throw new ApiException('Google hat kein dauerhaftes Token geliefert. Bitte noch einmal verbinden.');
        }

        // Google lässt einzelne Berechtigungen abwählen
        if (isset($data['scope']) && array_diff(\array_slice(explode(' ', self::OAUTH_SCOPE), 2), explode(' ', (string) $data['scope']))) {
            throw new ApiException('Bitte bei der Anmeldung alle Berechtigungen für den Kalender anhaken.');
        }

        $claims = json_decode((string) base64_decode(strtr(explode('.', (string) ($data['id_token'] ?? ''))[1] ?? '', '-_', '+/'), false), true);

        return [
            'credentials' => json_encode(['refresh_token' => (string) $data['refresh_token']] + json_decode($credentials, true), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            'email' => (string) ($claims['email'] ?? ''),
        ];
    }

    /**
     * Belegte Zeiten aller Kalender als Unix-Zeitstempel.
     *
     * @param list<string> $calendarIds
     *
     * @return list<array{int, int}>
     */
    public function busy(string $credentials, array $calendarIds, int $from, int $to): array
    {
        $data = $this->request($credentials, 'POST', 'freeBusy', ['json' => [
            'timeMin' => gmdate('Y-m-d\TH:i:s\Z', $from),
            'timeMax' => gmdate('Y-m-d\TH:i:s\Z', $to),
            'items' => array_map(static fn (string $id): array => ['id' => $id], $calendarIds),
        ]]);

        $busy = [];

        foreach ($calendarIds as $id) {
            $calendar = $data['calendars'][$id] ?? null;

            // Nicht freigegebene Kalender meldet Google als Fehler je Kalender, nicht als HTTP-Fehler
            if (null === $calendar || !empty($calendar['errors'])) {
                throw new ApiException(\sprintf('Kalender „%s“ ist nicht lesbar (%s). Ist er für das Dienstkonto freigegeben?', $id, $calendar['errors'][0]['reason'] ?? 'nicht gefunden'));
            }

            foreach ($calendar['busy'] ?? [] as $period) {
                $busy[] = [(int) strtotime($period['start']), (int) strtotime($period['end'])];
            }
        }

        return $busy;
    }

    /**
     * @param array<string, mixed> $event Felder nach https://developers.google.com/calendar/api/v3/reference/events
     */
    public function insertEvent(string $credentials, string $calendarId, array $event): string
    {
        return (string) $this->request($credentials, 'POST', 'calendars/'.rawurlencode($calendarId).'/events', ['json' => $event])['id'];
    }

    /**
     * Ergänzt den Eintrag um ein Google Meet und liefert dessen Link. Google legt die Konferenz asynchron an, meist
     * steht der Link schon in der ersten Antwort.
     */
    public function addMeet(string $credentials, string $calendarId, string $eventId): string
    {
        $path = 'calendars/'.rawurlencode($calendarId).'/events/'.rawurlencode($eventId);
        $event = $this->request($credentials, 'PATCH', $path.'?conferenceDataVersion=1', ['json' => [
            'conferenceData' => ['createRequest' => ['requestId' => bin2hex(random_bytes(12)), 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]],
        ]]);

        for ($try = 0; $try < 6; ++$try) {
            foreach ($event['conferenceData']['entryPoints'] ?? [] as $entry) {
                if ('video' === ($entry['entryPointType'] ?? '') && !empty($entry['uri'])) {
                    return (string) $entry['uri'];
                }
            }

            if ('pending' !== ($event['conferenceData']['createRequest']['status']['statusCode'] ?? '')) {
                break;
            }

            usleep(500000);
            $event = $this->request($credentials, 'GET', $path, []);
        }

        throw new ApiException('Google hat keinen Meet-Link angelegt.');
    }

    public function updateEvent(string $credentials, string $calendarId, string $eventId, array $event): void
    {
        $this->request($credentials, 'PATCH', 'calendars/'.rawurlencode($calendarId).'/events/'.rawurlencode($eventId), ['json' => $event]);
    }

    public function deleteEvent(string $credentials, string $calendarId, string $eventId): void
    {
        $this->request($credentials, 'DELETE', 'calendars/'.rawurlencode($calendarId).'/events/'.rawurlencode($eventId), [], [404, 410]);
    }

    /**
     * @param list<int> $ignore Statuscodes, die kein Fehler sind (z. B. schon gelöscht)
     */
    private function request(string $credentials, string $method, string $path, array $options, array $ignore = []): array
    {
        $options['auth_bearer'] = $this->token($credentials);

        try {
            $response = $this->httpClient->request($method, ($this->baseUrl ?: self::BASE).$path, $options);
            $status = $response->getStatusCode();

            if (\in_array($status, $ignore, true) || 204 === $status) {
                return [];
            }

            $data = $response->toArray(false);
        } catch (ExceptionInterface $exception) {
            throw new ApiException('Google Kalender nicht erreichbar: '.$exception->getMessage(), 0, $exception);
        }

        if ($status >= 400) {
            throw new ApiException(\sprintf('Google Kalender meldet %d: %s', $status, $data['error']['message'] ?? 'unbekannter Fehler'));
        }

        return $data;
    }

    private function token(string $credentials): string
    {
        if ($client = self::parseClient($credentials)) {
            return $this->clientToken($client);
        }

        $account = self::parseCredentials($credentials);

        return $this->cache->get('gratbooking_google_'.hash('sha256', $account['client_email'].$account['private_key']), function (ItemInterface $item) use ($account): string {
            $now = time();
            $segments = [
                self::base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                self::base64Url(json_encode(['iss' => $account['client_email'], 'scope' => self::SCOPE, 'aud' => $account['token_uri'], 'iat' => $now, 'exp' => $now + 3600])),
            ];

            if (!openssl_sign(implode('.', $segments), $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new ApiException('Der private Schlüssel des Dienstkontos lässt sich nicht verwenden.');
            }

            $segments[] = self::base64Url($signature);

            $data = $this->fetchToken($account['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments),
            ]);

            $item->expiresAfter(max(60, (int) ($data['expires_in'] ?? 3600) - 300));

            return (string) $data['access_token'];
        });
    }

    private function clientToken(array $client): string
    {
        if ('' === $client['refresh_token']) {
            throw new ApiException('Das Google-Konto ist noch nicht verbunden.');
        }

        return $this->cache->get('gratbooking_google_'.hash('sha256', $client['client_id'].$client['refresh_token']), function (ItemInterface $item) use ($client): string {
            $data = $this->fetchToken($client['token_uri'], [
                'grant_type' => 'refresh_token',
                'refresh_token' => $client['refresh_token'],
                'client_id' => $client['client_id'],
                'client_secret' => $client['client_secret'],
            ]);

            $item->expiresAfter(max(60, (int) ($data['expires_in'] ?? 3600) - 300));

            return (string) $data['access_token'];
        });
    }

    private function fetchToken(string $url, array $body): array
    {
        try {
            $data = $this->httpClient->request('POST', $url, ['body' => $body])->toArray(false);
        } catch (ExceptionInterface $exception) {
            throw new ApiException('Google-Anmeldung nicht erreichbar: '.$exception->getMessage(), 0, $exception);
        }

        if (empty($data['access_token'])) {
            throw new ApiException('Google-Anmeldung abgelehnt: '.($data['error_description'] ?? $data['error'] ?? 'unbekannter Fehler'));
        }

        return $data;
    }

    private static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
