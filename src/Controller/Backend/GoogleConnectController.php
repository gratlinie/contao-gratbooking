<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\Controller\Backend;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\Message;
use Contao\StringUtil;
use Contao\System;
use Doctrine\DBAL\Connection;
use Gratlinie\GratBookingBundle\ApiException;
use Gratlinie\GratBookingBundle\Google\GoogleCalendar;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * „Mit Google verbinden“ im Kalender: mit ?id= geht es zur Anmeldung bei Google, von dort zurück an dieselbe Adresse
 * mit ?state= und ?code= (oder ?error=). Das dauerhafte Token landet beim OAuth-Client im Schlüsselfeld des Kalenders.
 */
#[Route('/%contao.backend.route_prefix%/gratbooking/google', name: 'gratbooking_google', defaults: ['_scope' => 'backend'], methods: ['GET'])]
class GoogleConnectController extends AbstractController
{
    private const SESSION_KEY = 'gratbooking_google';

    public function __construct(
        private readonly Connection $db,
        private readonly GoogleCalendar $google,
        private readonly ContaoFramework $framework,
    ) {
    }

    public function __invoke(Request $request): RedirectResponse
    {
        $this->denyAccessUnlessGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'gb_calendars');
        $this->denyAccessUnlessGranted(ContaoCorePermissions::USER_CAN_EDIT_FIELD_OF_TABLE, 'tl_gb_calendar::googleCredentials');

        $this->framework->initialize();
        $this->framework->getAdapter(System::class)->loadLanguageFile('tl_gb_calendar');
        $lang = $GLOBALS['TL_LANG']['tl_gb_calendar'];
        $message = $this->framework->getAdapter(Message::class);
        $session = $request->getSession();
        $redirectUri = $this->generateUrl('gratbooking_google', [], UrlGeneratorInterface::ABSOLUTE_URL);

        if ($id = $request->query->getInt('id')) {
            $state = bin2hex(random_bytes(16));

            try {
                $url = $this->google->authUrl($this->credentials($id), $redirectUri, $state);
            } catch (ApiException $exception) {
                $message->addError(\sprintf($lang['connectFailed'], $exception->getMessage()));

                return $this->back($id);
            }

            $session->set(self::SESSION_KEY, ['state' => $state, 'id' => $id]);

            return $this->redirect($url);
        }

        $pending = $session->remove(self::SESSION_KEY);

        if (!\is_array($pending) || !hash_equals($pending['state'], (string) $request->query->get('state'))) {
            throw $this->createAccessDeniedException('Ungültige Rückkehr von Google.');
        }

        $id = (int) $pending['id'];

        if (!$code = (string) $request->query->get('code')) {
            $message->addError($lang['connectAborted']);

            return $this->back($id);
        }

        try {
            $result = $this->google->connect($this->credentials($id), $redirectUri, $code);
        } catch (ApiException $exception) {
            $message->addError(\sprintf($lang['connectFailed'], StringUtil::specialchars($exception->getMessage())));

            return $this->back($id);
        }

        $this->db->update('tl_gb_calendar', ['googleCredentials' => $result['credentials'], 'googleAccount' => $result['email'], 'tstamp' => time()], ['id' => $id]);
        $this->db->executeStatement("UPDATE tl_gb_calendar SET googleCalendarId = ? WHERE id = ? AND googleCalendarId = ''", [$result['email'] ?: 'primary', $id]);
        $message->addConfirmation(\sprintf($lang['connected'], StringUtil::specialchars($result['email'])));

        return $this->back($id);
    }

    private function credentials(int $id): string
    {
        return (string) $this->db->fetchOne('SELECT googleCredentials FROM tl_gb_calendar WHERE id = ?', [$id]);
    }

    private function back(int $id): RedirectResponse
    {
        return $this->redirect($this->generateUrl('contao_backend', ['do' => 'gb_calendars', 'act' => 'edit', 'id' => $id]));
    }
}
