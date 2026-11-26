<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Test\TestCase\View;

use Nata\ORM\Entity;
use PHPUnit\Framework\TestCase;
use PlatformAdmin\View\Layout;

/**
 * The platform layout's data from the app's configuration: the active item,
 * the dock, the badges and the operator's menu.
 */
class LayoutTest extends TestCase {

/**
 * A configuration with two sections.
 *
 * @return array Configure 'PlatformAdmin.layout'.
 */
    protected function _config(): array {
        return [
            'tenantHome' => ['url' => '/gestao', 'label' => 'Gestão'],
            'partials' => ['bell' => 'shared/_bell.tpl'],
            'menu' => [
                ['items' => [
                    ['label' => 'Painel', 'url' => '/plataforma', 'icon' => 'fa-house', 'controller' => 'dashboard', 'dock' => 'Painel'],
                    ['label' => 'Tenants', 'url' => '/plataforma/t', 'controller' => ['tenants', 'stickers'], 'dock' => 'Tenants'],
                    ['label' => 'Users', 'url' => '/plataforma/u', 'controller' => 'users', 'dock' => 'Users'],
                ]],
                ['title' => 'Operation', 'items' => [
                    ['label' => 'Tasks', 'url' => '/plataforma/tasks', 'controller' => 'tasks', 'badge' => 'tasks', 'dock' => 'Tasks'],
                    ['label' => 'Record', 'url' => '/plataforma/record', 'controller' => 'events', 'dock' => 'Record'],
                    ['label' => 'Flyer', 'url' => '/plataforma/flyer', 'external' => true],
                ]],
            ],
        ];
    }

/**
 * The current controller marks its item; the dock takes the first four
 * with a label, and "More" is active for the rest.
 *
 * @return void
 */
    public function testActiveItemAndDock(): void {
        $layout = Layout::build($this->_config(), 'Stickers', ['tasks' => 2]);

        $this->assertTrue($layout['sections'][0]['items'][1]['active'], 'one of the controllers of the item');
        $this->assertFalse($layout['sections'][0]['items'][0]['active']);
        $this->assertSame('Operation', $layout['sections'][1]['title']);
        $this->assertSame(['Painel', 'Tenants', 'Users', 'Tasks'], array_column($layout['dock'], 'dock'));
        $this->assertFalse($layout['more_active']);
        $this->assertSame(2, $layout['dock'][3]['badge']);
        $this->assertTrue($layout['sections'][1]['items'][2]['external']);
        $this->assertSame('shared/_bell.tpl', $layout['partials']['bell']);
        $this->assertSame('shared/_head.tpl', $layout['partials']['head'], 'the default partials');

        $this->assertTrue(Layout::build($this->_config(), 'events')['more_active'], 'an item outside the dock');
        $this->assertSame(0, Layout::build($this->_config(), 'events')['dock'][3]['badge'], 'no count, no badge');
    }

/**
 * The operator's initials, and the tenant's home only with a tenant.
 *
 * @return void
 */
    public function testOperator(): void {
        $layout = Layout::build($this->_config(), 'dashboard', [], new Entity(['name' => 'Ana Maria Costa', 'email' => 'ana@example.com', 'organization_id' => 4]));
        $this->assertSame('AC', $layout['user']['initials']);
        $this->assertSame('/gestao', $layout['tenant_home']['url']);

        $this->assertNull(Layout::build($this->_config(), 'dashboard', [], new Entity(['name' => 'Ana', 'organization_id' => null]))['tenant_home']);
        $this->assertSame('AN', Layout::initials('Ana'));
        $this->assertSame('?', Layout::initials('  '));
    }

}
