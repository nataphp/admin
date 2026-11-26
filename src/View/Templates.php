<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\View;

use Nata\Core\App;

/**
 * The package's templates. They live under templates/PlatformAdmin/, a
 * folder no app uses for anything else: a view rendered with the plugin
 * searches the app's folders first and then the package's, so an app's
 * file with the same name replaces the package's, and a generic name
 * (layout.tpl) would find the app's own.
 *
 * path() is for a view that is not rendered with the plugin: the support
 * banner in the tenant's own area.
 */
class Templates {

/**
 * The plugin's name.
 */
    const PLUGIN = 'PlatformAdmin';

/**
 * The platform layout (the view's layout name: templates/platform_admin_layout.tpl;
 * the view drops the folder of a layout's name, so it has none).
 */
    const LAYOUT = 'platform_admin_layout';

/**
 * The support banner for the tenant's layouts.
 */
    const SUPPORT_BANNER = 'PlatformAdmin/_support_banner.tpl';

/**
 * The absolute path of a template: the app's copy when it exists
 * (templates/http/PlatformAdmin/… or templates/PlatformAdmin/…), otherwise
 * the package's.
 *
 * @param string $relative Path under templates/ (e.g. 'PlatformAdmin/_support_banner.tpl').
 * @return string Absolute path.
 */
    public static function path(string $relative): string {
        $relative = str_replace('/', DS, ltrim($relative, '/'));
        $appRoot = rtrim(App::path('Template'), DS);
        foreach ([$appRoot . DS . 'http', $appRoot] as $folder) {
            if (is_file($folder . DS . $relative)) {
                return $folder . DS . $relative;
            }
        }

        return rtrim(App::path('Template', self::PLUGIN), DS) . DS . $relative;
    }

}
