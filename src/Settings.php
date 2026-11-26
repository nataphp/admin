<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin;

use Nata\Core\Configure;

/**
 * The app's configuration of the package (Configure 'PlatformAdmin'), with
 * the defaults:
 *
 * ```php
 * 'tenant' => [
 *     'table' => 'Organizations',            // the tenants table
 *     'nameField' => 'name',
 *     'param' => 'organizacao',              // the query parameter of the record's filter
 *     'label' => 'Estabelecimento',          // one tenant, as a field label
 *     'all' => 'Todos os estabelecimentos',  // the filter's first option
 *     'view' => '/plataforma/organizacoes/view/{id}', // the tenant's page in the platform
 *     'area' => '/gestao',                   // the tenant's own area, where a support session starts
 * ],
 * 'support' => [
 *     'start' => '/plataforma/organizacoes/support/{id}', // POST: enter (SupportActions::support)
 *     'end' => '/plataforma/organizacoes/support_end',    // POST: leave (the banner's button)
 *     'note' => '…',                         // under "Enter": what the owners see, what is blocked
 *     'tables' => ['Services' => 'Serviços'], // names of the tables in "What was done"
 * ],
 * 'events' => ['intro' => '…'],              // the sentence on top of the record
 * 'healthUrl' => '/saude',
 * 'titleSuffix' => ' · marcarte',          // after the title of the package's pages
 * ```
 */
class Settings {

/**
 * Defaults.
 */
    const DEFAULTS = [
        'tenant' => [
            'table' => 'Organizations',
            'nameField' => 'name',
            'param' => 'tenant',
            'label' => null,
            'all' => null,
            'view' => null,
            'area' => '/',
        ],
        'support' => [
            'start' => null,
            'end' => null,
            'note' => null,
            'tables' => [],
        ],
        'events' => [
            'intro' => null,
        ],
        'healthUrl' => null,
        'titleSuffix' => '',
    ];

/**
 * A group of the configuration, merged with the defaults.
 *
 * @param string $group 'tenant', 'support' or 'events'.
 * @return array Settings.
 */
    public static function group(string $group): array {
        return array_merge((array)(self::DEFAULTS[$group] ?? []), (array)Configure::read('PlatformAdmin.' . $group));
    }

/**
 * One setting.
 *
 * @param string $key Key ('healthUrl', 'tenant.view'…).
 * @return mixed Value.
 */
    public static function get(string $key) {
        $value = Configure::read('PlatformAdmin.' . $key);
        if ($value !== null) {
            return $value;
        }
        $parts = explode('.', $key, 2);
        if (count($parts) === 2) {
            return self::DEFAULTS[$parts[0]][$parts[1]] ?? null;
        }

        return self::DEFAULTS[$key] ?? null;
    }

/**
 * The tenant's page in the platform.
 *
 * @param int $tenantId Tenant id.
 * @return string|null URL, or null when the app has none.
 */
    public static function tenantUrl(int $tenantId): ?string {
        $view = self::get('tenant.view');

        return $view ? str_replace('{id}', (string)$tenantId, (string)$view) : null;
    }

}
