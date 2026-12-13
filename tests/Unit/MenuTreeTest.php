<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../models/Menu.php';
require_once __DIR__ . '/../../controllers/MenuController.php';

final class MenuTreeTest extends TestCase {
    private function sampleRows(): array {
        return [
            ['id' => 1, 'parent_id' => null, 'role_key' => 'student', 'label' => 'Home', 'href' => 'home.php', 'css_class' => '', 'active_on' => 'home.php', 'location' => 'both', 'sort_order' => 10, 'is_active' => true],
            ['id' => 2, 'parent_id' => null, 'role_key' => 'student', 'label' => 'Campus Maps', 'href' => 'map.php', 'css_class' => '', 'active_on' => 'map.php,emergency.php', 'location' => 'header', 'sort_order' => 20, 'is_active' => true],
            ['id' => 3, 'parent_id' => 2,    'role_key' => 'student', 'label' => 'Campus Map', 'href' => 'map.php', 'css_class' => '', 'active_on' => 'map.php', 'location' => 'header', 'sort_order' => 21, 'is_active' => true],
            ['id' => 4, 'parent_id' => 2,    'role_key' => 'student', 'label' => 'Emergency Map', 'href' => 'emergency.php', 'css_class' => '', 'active_on' => 'emergency.php', 'location' => 'header', 'sort_order' => 22, 'is_active' => true],
            ['id' => 5, 'parent_id' => 4,    'role_key' => 'student', 'label' => 'Exits Guide', 'href' => 'emergency.php#exits', 'css_class' => '', 'active_on' => '', 'location' => 'header', 'sort_order' => 23, 'is_active' => true],
        ];
    }

    public function testBuildTreeNestsSelfReferencingChildrenRecursively(): void {
        $tree = Menu::buildTree($this->sampleRows());

        $this->assertCount(2, $tree);
        $this->assertSame('Home', $tree[0]['label']);
        $this->assertEmpty($tree[0]['children']);

        $maps = $tree[1];
        $this->assertSame('Campus Maps', $maps['label']);
        $this->assertCount(2, $maps['children']);
        $this->assertSame('Campus Map', $maps['children'][0]['label']);
        $this->assertSame('Emergency Map', $maps['children'][1]['label']);
        $this->assertCount(1, $maps['children'][1]['children']);
        $this->assertSame('Exits Guide', $maps['children'][1]['children'][0]['label']);
    }

    public function testFromRowsToObjectsCreatesNestedMenuOopHierarchy(): void {
        $objects = Menu::fromRowsToObjects($this->sampleRows());

        $this->assertCount(2, $objects);
        $this->assertInstanceOf(Menu::class, $objects[1]);
        $this->assertInstanceOf(BaseModel::class, $objects[1]);

        $children = $objects[1]->getChildren();
        $this->assertCount(2, $children);
        $this->assertSame(2, $children[0]->getParentId());

        $encoded = json_decode(json_encode($objects[1]), true);
        $this->assertSame('Campus Maps', $encoded['label']);
        $this->assertCount(2, $encoded['children']);
    }

    public function testRenderHeaderAndFooterHtmlIncludesSubmenuAndActiveState(): void {
        $tree = Menu::buildTree($this->sampleRows());
        $html = Menu::renderHeaderHtml($tree, 'emergency.php');

        $this->assertStringContainsString('app-nav__item--has-children', $html);
        $this->assertStringContainsString('app-nav__submenu', $html);
        $this->assertStringContainsString('Campus Map', $html);
        $this->assertStringContainsString('href="emergency.php" class="app-nav__submenu-link" role="menuitem" aria-current="page"', $html);

        $footerHtml = Menu::renderFooterHtml([
            ['label' => 'Profile <Test>', 'href' => 'profile.php', 'active_on' => 'profile.php'],
        ], 'profile.php');
        $this->assertStringContainsString('Profile &lt;Test&gt;', $footerHtml);
        $this->assertStringContainsString('aria-current="page"', $footerHtml);
    }

    public function testUpdateRejectsSelfReferencingCycle(): void {
        $pdo = new FakePDO();
        $pdo->queueRows('SELECT * FROM menus WHERE id = ?', [
            ['id' => 10, 'parent_id' => null, 'role_key' => 'student', 'label' => 'Maps', 'href' => 'map.php', 'css_class' => '', 'active_on' => '', 'location' => 'header', 'sort_order' => 10, 'is_active' => true],
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot reference itself');
        Menu::update($pdo, 10, ['parent_id' => 10]);
    }

    public function testMenuControllerReturnsTreeAndMetaForRole(): void {
        $pdo = new FakePDO();
        $pdo->queueRows('FROM menus', $this->sampleRows());

        $ctrl = new MenuController($pdo);
        $res  = $ctrl->getForRole('student', 'header');

        $this->assertSame(200, $res['status']);
        $this->assertTrue($res['body']['success']);
        $this->assertSame('STUDENT', $res['body']['meta']['badgeLabel']);
        $this->assertCount(2, $res['body']['items']);
    }
}
