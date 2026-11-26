<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Controller\Traits;

use Nata\Log\Log;
use PlatformAdmin\Health\Heartbeats;
use Throwable;

/**
 * The health URL for an external monitor (UptimeRobot, Better Stack…):
 * "ok" with 200, or the list of problems with 503. Public, never cached,
 * never indexed.
 *
 * ```php
 * public function health() {
 *     return $this->_healthResponse(new \App\Service\Health\Heartbeats());
 * }
 * ```
 */
trait HealthCheck {

/**
 * The response of the health URL.
 *
 * @param \PlatformAdmin\Health\Heartbeats $heartbeats The app's heartbeats.
 * @return \Nata\Http\Response Plain text.
 */
    protected function _healthResponse(Heartbeats $heartbeats) {
        try {
            $problems = $heartbeats->problems();
        } catch (Throwable $throwable) {
            Log::write('error', 'Health check: ' . $throwable->getMessage());
            $problems = [__d('platform_admin', 'database: no answer')];
        }
        $this->autoRender = false;
        $this->response->type('text/plain');
        $this->response->header('Cache-Control', 'no-store');
        $this->response->header('X-Robots-Tag', 'noindex');
        $this->response->statusCode($problems === [] ? 200 : 503);
        $this->response->body($problems === [] ? "ok\n" : implode("\n", $problems) . "\n");

        return $this->response;
    }

}
