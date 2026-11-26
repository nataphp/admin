<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Controller\Traits;

use PlatformAdmin\Health\Heartbeats;
use PlatformAdmin\Settings;

/**
 * The scheduled tasks page of the platform: the last run of each command
 * of the cron and whether it stopped or fails. For an app controller that
 * also uses PlatformArea:
 *
 * ```php
 * class Tasks extends App {
 *     use TasksPage;
 *
 *     protected function _heartbeats(): Heartbeats {
 *         return new \App\Service\Health\Heartbeats();
 *     }
 * }
 * ```
 */
trait TasksPage {

/**
 * The app's heartbeats (with its COMMANDS).
 *
 * @return \PlatformAdmin\Health\Heartbeats Heartbeats.
 */
    abstract protected function _heartbeats(): Heartbeats;

/**
 * The commands and their last run.
 *
 * @return void
 */
    public function index() {
        $this->title(__d('platform_admin', 'Scheduled tasks') . Settings::get('titleSuffix'));
        $this->set([
            'rows' => $this->_heartbeats()->report(),
            'health_url' => Settings::get('healthUrl'),
        ]);
        $this->viewBuilder()->template('/PlatformAdmin/tasks');
    }

}
