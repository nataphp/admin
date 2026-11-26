<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Controller\Traits;

use Nata\Core\Configure;
use PlatformAdmin\View\Layout;
use PlatformAdmin\View\Templates;

/**
 * For the app's platform controllers: render with the package's layout
 * (templates/platform_admin_layout.tpl) and partials (PlatformAdmin/_*.tpl).
 *
 * The view gets the plugin, so the package's templates are searched after
 * the app's: the app's own views (Platform/Organizations/…) are found as
 * before, and an app's file with the same name (platform_admin_layout.tpl,
 * PlatformAdmin/_empty.tpl) replaces the package's. The names are the
 * package's own, because any app file on the way up (templates/http/layout.tpl)
 * would win over a deeper file of the package.
 */
trait PlatformArea {

/**
 * Use the package's layout, with the menu of Configure
 * 'PlatformAdmin.layout' (see Layout). An HTMX request without a layout
 * keeps none.
 *
 * @param object|null $user The operator.
 * @param array<string, int> $badges Counts by badge key (e.g. ['tasks' => 2]).
 * @return void
 */
    protected function _platformLayout(?object $user, array $badges = []): void {
        $view = $this->viewBuilder();
        $view->plugin(Templates::PLUGIN);
        if ($view->layout() === 'layout') {
            $view->layout(Templates::LAYOUT);
        }
        $controller = strtolower((string)($this->request->params['controller'] ?? ''));
        $this->set('platform', Layout::build((array)Configure::read('PlatformAdmin.layout'), $controller, $badges, $user));
    }

}
