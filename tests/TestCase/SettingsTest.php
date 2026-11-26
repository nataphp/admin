<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Test\TestCase;

use Nata\Core\Configure;
use PHPUnit\Framework\TestCase;
use PlatformAdmin\Settings;

/**
 * The app's configuration of the package, with the defaults.
 */
class SettingsTest extends TestCase {

/**
 * The configuration before the test.
 *
 * @var mixed
 */
    protected $_saved;

/**
 * Keep the app's configuration.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_saved = Configure::read('PlatformAdmin');
    }

/**
 * Put it back.
 *
 * @return void
 */
    protected function tearDown(): void {
        Configure::write('PlatformAdmin', $this->_saved);
        parent::tearDown();
    }

/**
 * A group merges the app's values over the defaults; a single key falls
 * back to its default.
 *
 * @return void
 */
    public function testDefaultsAndOverrides(): void {
        Configure::write('PlatformAdmin', ['tenant' => ['param' => 'restaurante', 'view' => '/admin/restaurantes/{id}']]);

        $tenant = Settings::group('tenant');
        $this->assertSame('restaurante', $tenant['param']);
        $this->assertSame('Organizations', $tenant['table'], 'the default');
        $this->assertSame('/admin/restaurantes/7', Settings::tenantUrl(7));
        $this->assertSame('', Settings::get('titleSuffix'));
        $this->assertSame([], Settings::get('support.tables'));

        Configure::write('PlatformAdmin', []);
        $this->assertNull(Settings::tenantUrl(7), 'no page for a tenant');
    }

}
