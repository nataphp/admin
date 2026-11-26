<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Controller\Traits;

use Nata\ORM\TableRegistry;
use PlatformAdmin\Audit\PlatformEvents;
use PlatformAdmin\Settings;

/**
 * The platform's record page: what the platform did to each tenant and the
 * support access, filtered by tenant and kind, a page at a time (HTMX
 * swaps #event-results). The changes made during a support session only on
 * request. For an app controller that also uses PlatformArea:
 *
 * ```php
 * class Events extends App {
 *     use EventsPage;
 *
 *     protected function _platformEvents(): PlatformEvents {
 *         return new \App\Service\Platform\PlatformEvents();
 *     }
 * }
 * ```
 *
 * The query parameters: the tenant (Settings 'tenant.param'), tipo,
 * alteracoes and pagina.
 */
trait EventsPage {

/**
 * The app's record (with its labels and kinds).
 *
 * @return \PlatformAdmin\Audit\PlatformEvents Record.
 */
    abstract protected function _platformEvents(): PlatformEvents;

/**
 * The record, newest first.
 *
 * @return void
 */
    public function index() {
        $this->title(__d('platform_admin', 'Record') . Settings::get('titleSuffix'));
        $tenant = Settings::group('tenant');
        $tenantParam = (string)$tenant['param'];
        $events = $this->_platformEvents();
        $kinds = $events->kinds();
        $tenantId = (int)$this->request->query($tenantParam);
        $kind = (string)$this->request->query('tipo');
        if (!isset($kinds[$kind])) {
            $kind = '';
        }
        $withRequests = (string)$this->request->query('alteracoes') === '1';
        $result = $events->page([
            'tenant_id' => $tenantId,
            'event' => $kind,
            'requests' => $withRequests,
        ], (int)$this->request->query('pagina'));
        $pageQuery = array_filter([
            $tenantParam => $tenantId ?: '',
            'tipo' => $kind,
            'alteracoes' => $withRequests ? '1' : '',
        ], fn($value) => $value !== '');

        $this->set([
            'rows' => $events->rows($result['events']),
            'filters' => ['tenant' => $tenantId, 'tipo' => $kind, 'alteracoes' => $withRequests],
            'tenant_settings' => $tenant,
            'events_url' => strtok((string)$this->request->here(false), '?'),
            'intro' => Settings::get('events.intro'),
            'page_query' => $pageQuery ? '&' . http_build_query($pageQuery) : '',
            'kind_options' => $kinds,
            'tenant_options' => $this->_tenantOptions(),
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
        ]);
        $this->viewBuilder()->template('/PlatformAdmin/events');
        if ($this->request->is('htmx')) {
            if ($this->request->header('HX-History-Restore-Request') === 'true') {
                // A history restore replaces the body: the whole page (Nata drops the layout on htmx).
                $this->viewBuilder()->layout('layout');
            } else {
                $this->viewBuilder()->template('/PlatformAdmin/_events');
            }
        }
    }

/**
 * The tenants for the filter, by name.
 *
 * @return array<int, string> Id => name.
 */
    protected function _tenantOptions(): array {
        $table = (string)Settings::get('tenant.table');
        $nameField = (string)Settings::get('tenant.nameField');
        $options = [];
        $tenants = TableRegistry::get($table)->find()
            ->select([$table . '.id', $table . '.' . $nameField])
            ->order([$table . '.' . $nameField => 'ASC'])
            ->all();
        foreach ($tenants as $tenant) {
            $options[(int)$tenant->id] = (string)$tenant->{$nameField};
        }

        return $options;
    }

}
