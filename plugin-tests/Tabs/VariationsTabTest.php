<?php

namespace Ksfraser\FA_ProductAttributes\Test\Tabs;

use Ksfraser\FA_ProductAttributes\Variations\Dao\VariationsDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductAttributesDao;
use Ksfraser\FA_ProductAttributes\Tabs\VariationsTab;
use Ksfraser\ModulesDAO\Db\DbAdapterInterface;
use PHPUnit\Framework\TestCase;

class VariationsTabTest extends TestCase
{
    /** @var VariationsDao|\PHPUnit\Framework\MockObject\MockObject */
    private $dao;

    /** @var ProductAttributesDao|\PHPUnit\Framework\MockObject\MockObject */
    private $coreDao;

    /** @var DbAdapterInterface|\PHPUnit\Framework\MockObject\MockObject */
    private $db;

    /** @var VariationsTab */
    private $tab;

    protected function setUp(): void
    {
        $this->dao     = $this->createMock(VariationsDao::class);
        $this->coreDao = $this->createMock(ProductAttributesDao::class);
        $this->db      = $this->createMock(DbAdapterInterface::class);
        $this->tab     = new VariationsTab($this->dao, $this->coreDao, $this->db);
    }

    public function testGetName(): void
    {
        $this->assertSame('product_variations', $this->tab->getName());
    }

    public function testGetTabKey(): void
    {
        $this->assertSame('product_variations', $this->tab->getTabKey());
    }

    public function testGetTabLabel(): void
    {
        $this->assertSame('Variations', $this->tab->getTabLabel());
    }

    public function testRenderTabContentEmptyStockId(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->never())->method('getProductParent');

        ob_start();
        $this->tab->renderTabContent('');
        $output = ob_get_clean();

        $this->assertStringContainsString('Assigned Categories', $output);
    }

    /**
     * Regression: Verify no <form> tag is rendered (fix for nested form bug #15/#16).
     */
    public function testRenderDoesNotContainFormTag(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->once())->method('getProductParent')->willReturn(null);

        ob_start();
        $this->tab->renderTabContent('SKU001');
        $output = ob_get_clean();

        $this->assertStringNotContainsString('<form', $output);
        $this->assertStringNotContainsString('</form>', $output);
    }

    public function testRenderShowsActionButtons(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->once())->method('getProductParent')->willReturn(null);

        ob_start();
        $this->tab->renderTabContent('SKU001');
        $output = ob_get_clean();

        $this->assertStringContainsString('generate_combos', $output);
        $this->assertStringContainsString('create_child_product', $output);
    }

    public function testRenderShowsSelectiveCloneCheckboxes(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->once())->method('getProductParent')->willReturn(null);

        ob_start();
        $this->tab->renderTabContent('SKU001');
        $output = ob_get_clean();

        $this->assertStringContainsString('name="clone_sales_price"', $output);
        $this->assertStringContainsString('name="clone_purchase_data"', $output);
        $this->assertStringContainsString('name="clone_urls"', $output);
        $this->assertStringContainsString('name="clone_media"', $output);
        $this->assertStringNotContainsString('<form', $output);
    }

    public function testRenderShowsParentInfo(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->once())->method('getProductParent')->willReturn([
            'stock_id' => 'PARENT001',
            'description' => 'Parent Product',
        ]);

        ob_start();
        $this->tab->renderTabContent('CHILD001');
        $output = ob_get_clean();

        $this->assertStringContainsString('PARENT001', $output);
        $this->assertStringContainsString('Parent Product', $output);
    }

    /**
     * Regression: Child products show category assignments read-only (issue #52).
     * No Assign DDL, no Remove / Manage Values actions, no generate or create buttons.
     */
    public function testChildProductAssignmentsReadOnly(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->once())->method('getProductParent')->willReturn([
            'stock_id' => 'PARENT001',
            'description' => 'Parent Product',
        ]);
        $this->coreDao->expects($this->once())->method('listCategoriesWithAssignedValues')->willReturn([[
            'id' => 1,
            'label' => 'Colour',
        ]]);

        ob_start();
        $this->tab->renderTabContent('CHILD001');
        $output = ob_get_clean();

        $this->assertStringContainsString('Parent Product', $output);
        $this->assertStringContainsString('inherited from parent', $output);
        $this->assertStringNotContainsString('create_child_product', $output, 'Create Child must not render on a child product');
        $this->assertStringNotContainsString('generate_variations', $output, 'Generate Variations must not render on a child product');
        $this->assertStringNotContainsString('assign_category_submit', $output, 'Assign Category DDL must not render on a child product');
        $this->assertStringNotContainsString('unassign_category_submit', $output, 'Remove button must not render on a child product');
    }

    /**
     * Regression (#52/#45): A child product whose product_attribute_assignments rows
     * carry no parent_stock_id must still be recognised as a child via the canonical
     * product_hierarchy table. Buttons stay hidden and assignments render read-only.
     */
    public function testChildDetectedViaCanonicalProductHierarchy(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->never())->method('getProductParent');
        $this->coreDao->expects($this->once())
            ->method('getProductParent')
            ->with('CHILD001')
            ->willReturn('PARENT001');
        $this->dao->expects($this->once())
            ->method('getParentProductData')
            ->with('PARENT001')
            ->willReturn(['stock_id' => 'PARENT001', 'description' => 'Parent Product']);
        $this->coreDao->expects($this->once())->method('listCategoriesWithAssignedValues')->willReturn([]);

        ob_start();
        $this->tab->renderTabContent('CHILD001');
        $output = ob_get_clean();

        $this->assertStringContainsString('PARENT001', $output);
        $this->assertStringNotContainsString('create_child_product', $output, 'Create Child must not render on a child product');
        $this->assertStringNotContainsString('generate_variations', $output, 'Generate Variations must not render on a child product');
    }

    /**
     * Regression: Action buttons should not render when no product is selected (issue #52).
     */
    public function testActionButtonsHiddenWithEmptyStockId(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->never())->method('getProductParent');

        ob_start();
        $this->tab->renderTabContent('');
        $output = ob_get_clean();

        $this->assertStringNotContainsString('create_child_product', $output, 'Create Child button should not render with no product');
        $this->assertStringNotContainsString('generate_variations', $output, 'Generate Variations should not render with no product');
    }

    /**
     * Parent products on the Variations tab cannot assign/unassign categories
     * either (that moved to the admin assignments page). Assigned categories
     * render display-only: no Actions column, no assign dropdown, no Remove.
     */
    public function testParentAssignmentsDisplayOnly(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->once())->method('getProductParent')->willReturn(null);
        $this->coreDao->expects($this->once())->method('listCategoriesWithAssignedValues')->willReturn([[
            'id' => 1,
            'label' => 'Colour',
        ]]);
        $this->coreDao->expects($this->once())->method('listActiveValues')->willReturn([['id' => 1]]);

        ob_start();
        $this->tab->renderTabContent('SKU001');
        $output = ob_get_clean();

        $this->assertStringContainsString('Colour', $output);
        $this->assertStringContainsString('1 values', $output);
        $this->assertStringNotContainsString('assign_category_submit', $output, 'Assign Category must not render on the Variations tab');
        $this->assertStringNotContainsString('unassign_category_submit', $output, 'Remove button must not render on the Variations tab');
        $this->assertStringNotContainsString('Manage Values', $output, 'Manage Values belongs on the admin page');
        $this->assertStringNotContainsString('<th>Actions</th>', $output, 'No Actions column in display-only mode');
    }

    /**
     * "Generate Combinations" persists a combo pool that must be visible on the
     * tab even before any child products exist (issue #52 user report: "saved
     * 168 but switching tabs shows nothing").
     */
    public function testRenderShowsSavedCombinationPool(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->once())->method('getProductParent')->willReturn(null);
        $this->db->method('getTablePrefix')->willReturn('fa_');
        $this->db->method('query')->willReturn([
            ['id' => 1, 'value_set_key' => '16', 'slug_key' => 'Awesome', 'value_set' => '[]', 'child_stock_id' => null],
            ['id' => 2, 'value_set_key' => '17', 'slug_key' => 'OK', 'value_set' => null, 'child_stock_id' => '101-OK'],
        ]);

        ob_start();
        $this->tab->renderTabContent('101');
        $output = ob_get_clean();

        $this->assertStringContainsString('Saved Combinations', $output);
        $this->assertStringContainsString('Awesome', $output);
        $this->assertStringContainsString('Pending', $output);
        $this->assertStringContainsString('Created as 101-OK', $output);
    }

    public function testRenderPoolHiddenForChildProduct(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->dao->expects($this->once())->method('getProductParent')->willReturn([
            'stock_id' => 'PARENT001',
            'description' => 'Parent Product',
        ]);
        $this->db->expects($this->never())->method('query');

        ob_start();
        $this->tab->renderTabContent('CHILD001');
        $output = ob_get_clean();

        $this->assertStringNotContainsString('Saved Combinations', $output);
    }

    public function testHandleSaveDoesNothing(): void
    {
        $this->tab->handleSave('SKU001', []);
        $this->assertTrue(true);
    }

    public function testHandleDeleteClearsParentRelationship(): void
    {
        $this->dao->expects($this->once())
            ->method('clearParentRelationship')
            ->with('SKU001');
        $this->coreDao->expects($this->once())
            ->method('setProductParent')
            ->with('SKU001', null);

        $this->tab->handleDelete('SKU001');
    }
}
