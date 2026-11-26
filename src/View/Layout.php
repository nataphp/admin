<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\View;

/**
 * What the platform layout (templates/http/Platform/layout.tpl) shows, from
 * the app's configuration (Configure 'PlatformAdmin.layout'): the menu in
 * sections, the phone dock, the operator's account menu and the app's
 * partials (head, brand, bell, scripts).
 *
 * ```php
 * 'layout' => [
 *     'home' => '/plataforma',
 *     'logout' => '/sair',
 *     'tenantKey' => 'organization_id',
 *     'tenantHome' => ['url' => '/gestao', 'label' => 'Gestão', 'icon' => 'fa-calendar-days'],
 *     'partials' => ['head' => 'shared/_head.tpl', 'brand' => 'shared/_logo.tpl', 'bell' => 'shared/_notify_bell.tpl', 'scripts' => 'shared/_platform_scripts.tpl'],
 *     'menu' => [
 *         ['items' => [
 *             ['label' => 'Painel', 'url' => '/plataforma', 'icon' => 'fa-house', 'controller' => 'dashboard', 'dock' => 'Painel'],
 *         ]],
 *         ['title' => 'Operação', 'items' => [
 *             ['label' => 'Tarefas', 'url' => '/plataforma/tarefas', 'icon' => 'fa-heart-pulse', 'controller' => 'tasks', 'badge' => 'tasks'],
 *         ]],
 *     ],
 * ]
 * ```
 *
 * An item is active when its controller (one name or a list) is the current
 * one. Up to DOCK_ITEMS items with a 'dock' label go to the phone dock,
 * followed by "More", which opens the menu. A 'badge' names a count the app
 * passes on each page (tasks with problems, unanswered requests); zero shows
 * nothing.
 */
class Layout {

/**
 * Items in the phone dock, before "More".
 */
    const DOCK_ITEMS = 4;

/**
 * Default partials of the app.
 */
    const PARTIALS = [
        'head' => 'shared/_head.tpl',
        'brand' => 'shared/_logo.tpl',
        'bell' => null,
        'scripts' => 'shared/_scripts.tpl',
    ];

/**
 * The layout's data.
 *
 * @param array $config Configure 'PlatformAdmin.layout'.
 * @param string $controller Current controller, lower case (e.g. 'organizations').
 * @param array<string, int> $badges Counts by badge key.
 * @param object|null $user The operator.
 * @return array{home: string, logout: string, partials: array, sections: array, dock: array, more_active: bool, user: array|null, tenant_home: array|null} Data.
 */
    public static function build(array $config, string $controller, array $badges = [], ?object $user = null): array {
        $sections = [];
        $dock = [];
        foreach ((array)($config['menu'] ?? []) as $section) {
            $items = [];
            foreach ((array)($section['items'] ?? []) as $item) {
                $item = static::_item($item, $controller, $badges);
                $items[] = $item;
                if ($item['dock'] !== null && count($dock) < static::DOCK_ITEMS) {
                    $dock[] = $item;
                }
            }
            $sections[] = ['title' => $section['title'] ?? null, 'items' => $items];
        }
        $moreActive = true;
        foreach ($dock as $item) {
            if ($item['active']) {
                $moreActive = false;
            }
        }

        $tenantKey = (string)($config['tenantKey'] ?? 'organization_id');
        $tenantHome = $config['tenantHome'] ?? null;
        $showTenantHome = $user !== null && $tenantHome && !empty($user->{$tenantKey});

        return [
            'home' => (string)($config['home'] ?? '/plataforma'),
            'logout' => (string)($config['logout'] ?? '/sair'),
            'partials' => array_merge(static::PARTIALS, (array)($config['partials'] ?? [])),
            'sections' => $sections,
            'dock' => $dock,
            'more_active' => $dock && $moreActive,
            'user' => $user !== null ? [
                'name' => (string)($user->name ?? ''),
                'email' => (string)($user->email ?? ''),
                'initials' => static::initials((string)($user->name ?? '')),
            ] : null,
            'tenant_home' => $showTenantHome ? [
                'url' => (string)$tenantHome['url'],
                'label' => (string)$tenantHome['label'],
                'icon' => (string)($tenantHome['icon'] ?? 'fa-briefcase'),
            ] : null,
        ];
    }

/**
 * The initials of a name: the first and the last word ("Ana Maria Costa" →
 * "AC"), or the first two letters of a single word.
 *
 * @param string $name Name.
 * @return string Initials, or '?' without a name.
 */
    public static function initials(string $name): string {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if (!$words) {
            return '?';
        }
        if (count($words) === 1) {
            return mb_strtoupper(mb_substr($words[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[count($words) - 1], 0, 1));
    }

/**
 * One menu item, with its state.
 *
 * @param array $item Configured item.
 * @param string $controller Current controller.
 * @param array<string, int> $badges Counts by badge key.
 * @return array{label: string, url: string, icon: string, active: bool, dock: string|null, badge: int, badge_tone: string, external: bool} Item.
 */
    protected static function _item(array $item, string $controller, array $badges): array {
        $controllers = array_map('strtolower', (array)($item['controller'] ?? []));
        $badgeKey = $item['badge'] ?? null;

        return [
            'label' => (string)$item['label'],
            'url' => (string)$item['url'],
            'icon' => (string)($item['icon'] ?? 'fa-circle'),
            'active' => $controller !== '' && in_array(strtolower($controller), $controllers, true),
            'dock' => isset($item['dock']) && $item['dock'] !== false ? (string)$item['dock'] : null,
            'badge' => $badgeKey !== null ? (int)($badges[$badgeKey] ?? 0) : 0,
            'badge_tone' => (string)($item['badgeTone'] ?? 'error'),
            'external' => !empty($item['external']),
        ];
    }

}
