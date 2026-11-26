<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Controller\Traits;

use PlatformAdmin\Audit\PlatformEvents;
use PlatformAdmin\Settings;
use PlatformAdmin\Support\SupportAccess;
use PlatformAdmin\Support\SupportAccessException;
use Throwable;

/**
 * Entering and leaving a tenant's area (POST), and the state of the support
 * access for the tenant's page (the partial PlatformAdmin/_support_card.tpl).
 * For the app's controller of the tenants in the platform:
 *
 * ```php
 * class Organizations extends App {
 *     use SupportActions;
 *
 *     protected function _supportAccess(): SupportAccess { return new \App\Service\Platform\SupportAccess(); }
 *     protected function _supportEvents(): PlatformEvents { return new \App\Service\Platform\PlatformEvents(); }
 *     protected function _supportTenant($id) { return $this->_getOrganization($id); }
 * }
 * ```
 *
 * The routes are the app's (Settings 'support.start' and 'support.end'). Entering goes to
 * Settings 'tenant.area'; leaving goes back to the tenant's page
 * ('tenant.view', at #suporte).
 */
trait SupportActions {

/**
 * The app's support access.
 *
 * @return \PlatformAdmin\Support\SupportAccess Support access.
 */
    abstract protected function _supportAccess(): SupportAccess;

/**
 * The app's record.
 *
 * @return \PlatformAdmin\Audit\PlatformEvents Record.
 */
    abstract protected function _supportEvents(): PlatformEvents;

/**
 * A tenant by id (404 when it does not exist).
 *
 * @param int|string|null $id Tenant id.
 * @return \Nata\ORM\Entity Tenant.
 * @throws \NotFoundException When it does not exist.
 */
    abstract protected function _supportTenant($id);

/**
 * The exceptions that mean "refused" (their message is shown): the
 * package's, and the app's when its SupportAccess::_refuse() throws its own.
 *
 * @return array<int, class-string> Exception classes.
 */
    protected function _supportRefusals(): array {
        return [SupportAccessException::class];
    }

/**
 * Enter the tenant's area (POST): a support session, only while it is
 * being set up or with an owner's authorization.
 *
 * @param int|string $id Tenant id.
 * @return \Nata\Http\Response Redirect to the tenant's area, or back to its page.
 * @throws \Throwable When the start fails for another reason.
 */
    public function support($id = null) {
        $this->request->allowMethod(['post']);
        $tenant = $this->_supportTenant($id);
        $access = $this->_supportAccess();
        try {
            $session = $access->start($this->getAuthUser(), $tenant, ['ip' => (string)$this->request->clientIp()]);
        } catch (Throwable $throwable) {
            if (!$this->_isSupportRefusal($throwable)) {
                throw $throwable;
            }
            $this->Alert->error($throwable->getMessage());

            return $this->redirect($this->_supportTenantUrl((int)$tenant->id));
        }
        $this->request->getSession()->write($access::SESSION_KEY, (int)$session->id);

        return $this->redirect((string)Settings::get('tenant.area'));
    }

/**
 * Leave the support session (POST) and go back to the tenant's page.
 *
 * @return \Nata\Http\Response Redirect.
 */
    public function supportEnd() {
        $this->request->allowMethod(['post']);
        $access = $this->_supportAccess();
        $session = $this->request->getSession();
        $tenantId = $access->end($this->getAuthUser(), (int)$session->read($access::SESSION_KEY));
        $session->delete($access::SESSION_KEY);
        $this->Alert->success(__d('platform_admin', 'You left the support session.'));

        return $this->redirect($tenantId ? $this->_supportTenantUrl($tenantId) : (string)(Settings::get('layout.home') ?: '/'));
    }

/**
 * The support access of a tenant, for PlatformAdmin/_support_card.tpl:
 * whether the operator may enter now and why, and the latest sessions with
 * what each one did (the changes and, by table, the versions saved).
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @param bool $isOwn Whether it is the operator's own tenant.
 * @param int $limit Sessions.
 * @return array{allowed: bool, status: string, session_minutes: int, action: string, note: string|null, sessions: array} State.
 */
    protected function _supportState($tenant, bool $isOwn, int $limit = 5): array {
        $access = $this->_supportAccess();
        $events = $this->_supportEvents();
        $sessions = $access->recent((int)$tenant->id, $limit);
        $counts = $events->requestCounts(array_map(fn($session) => (int)$session->id, $sessions));
        $tables = (array)Settings::get('support.tables');
        $rows = [];
        foreach ($sessions as $session) {
            $requests = $counts[(int)$session->id] ?? 0;
            $rows[] = [
                'session' => $session,
                'kind' => $access->kindLabel($session),
                'end' => $access->endLabel($session),
                'requests' => $requests,
                'lines' => $requests > 0 ? array_values(array_filter($events->forSession((int)$session->id), fn($line) => $line->event === PlatformEvents::SUPPORT_REQUEST)) : [],
                'versions' => implode(', ', $events->versionLabels($events->versionsDuring($session), $tables)),
            ];
        }

        return $access->status($tenant, $isOwn) + [
            'session_minutes' => $access::SESSION_MINUTES,
            'action' => $this->_supportActionUrl((int)$tenant->id),
            'note' => Settings::get('support.note'),
            'sessions' => $rows,
        ];
    }

/**
 * The URL that starts a session (the form of the card): Settings
 * 'support.start' with the tenant's id.
 *
 * @param int $tenantId Tenant id.
 * @return string URL.
 */
    protected function _supportActionUrl(int $tenantId): string {
        return str_replace('{id}', (string)$tenantId, (string)Settings::get('support.start'));
    }

/**
 * The tenant's page, at the support card.
 *
 * @param int $tenantId Tenant id.
 * @return string URL.
 */
    protected function _supportTenantUrl(int $tenantId): string {
        return (Settings::tenantUrl($tenantId) ?? '/') . '#suporte';
    }

/**
 * Whether an exception is a refusal of the access.
 *
 * @param \Throwable $throwable Exception.
 * @return bool True when refused.
 */
    protected function _isSupportRefusal(Throwable $throwable): bool {
        foreach ($this->_supportRefusals() as $class) {
            if ($throwable instanceof $class) {
                return true;
            }
        }

        return false;
    }

}
