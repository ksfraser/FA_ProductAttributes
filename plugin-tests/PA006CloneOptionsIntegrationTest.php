<?php

namespace Ksfraser\FA_ProductAttributes\Test\Integration;

use Ksfraser\FA_ProductAttributes\Actions\CreateChildProductAction;
use Ksfraser\FA_ProductAttributes\Dao\ProductAttributesDao;
use Ksfraser\FA_ProductAttributes\Variations\Dao\CombosDao;
use Ksfraser\FA_ProductAttributes\Variations\Dao\VariationsDao;
use Ksfraser\FA_ProductAttributes\Variations\UI\VariationActionButtons;
use Ksfraser\ModulesDAO\Db\DbAdapterInterface;
use PHPUnit\Framework\TestCase;

class PA006CloneOptionsIntegrationTest extends TestCase
{
    public function testRenderedCloneOptionsDriveCreateChildProductAction(): void
    {
        $names = ['clone_sales_price', 'clone_purchase_data', 'clone_urls', 'clone_media'];

        $ui = new VariationActionButtons();
        ob_start();
        $ui->render(true, true);
        $html = ob_get_clean();

        foreach ($names as $name) {
            $this->assertStringContainsString('name="' . $name . '"', $html);
        }

        $post = ['stock_id' => 'P'];
        foreach ($names as $name) {
            $post[$name] = '1';
        }

        $executed = [];
        [$action, $db] = $this->makeAction($executed);
        $action->handle($post);

        $this->assertCount(4, $executed);
        $this->assertStringContainsString('`fa_prices`', $executed[0]);
        $this->assertStringContainsString('`fa_purch_data`', $executed[1]);
        $this->assertStringContainsString('`fa_product_media_attachments`', $executed[2]);
        $this->assertStringContainsString('`fa_product_media`', $executed[3]);
    }

    public function testNoRenderedOptionsSelectedClonesNoOptionalData(): void
    {
        $executed = [];
        [$action] = $this->makeAction($executed);
        $action->handle(['stock_id' => 'P']);

        $this->assertSame([], $executed);
    }

    private function makeAction(array &$executed): array
    {
        $variationsDao = $this->createMock(VariationsDao::class);
        $variationsDao->method('getProductParent')->willReturn(null);
        $variationsDao->method('getParentProductData')->willReturn(['stock_id' => 'P', 'description' => 'P']);

        $coreDao = $this->createMock(ProductAttributesDao::class);
        $coreDao->method('getProductParent')->willReturn(null);

        $combosDao = $this->createMock(CombosDao::class);
        $combosDao->method('listCombos')->willReturn([
            ['id' => 1, 'slug_key' => 'red', 'child_stock_id' => null, 'value_set' => [['category_id' => 1, 'value_id' => 1, 'slug' => 'red']]],
        ]);
        $combosDao->method('listPoolChildStockIds')->willReturn([]);
        $combosDao->method('listChildrenByParent')->willReturn([]);

        $db = $this->createMock(DbAdapterInterface::class);
        $db->method('getTablePrefix')->willReturn('fa_');
        $db->method('query')->willReturnCallback(function ($sql) {
            if (strpos($sql, 'SHOW COLUMNS FROM `fa_product_media_attachments`') !== false) {
                return [['Field' => 'id'], ['Field' => 'stock_id'], ['Field' => 'url'], ['Field' => 'description']];
            }
            if (strpos($sql, 'SHOW COLUMNS FROM `fa_product_media`') !== false) {
                return [['Field' => 'id'], ['Field' => 'stock_id'], ['Field' => 'url'], ['Field' => 'media_type']];
            }
            if (strpos($sql, 'FROM `fa_stock_master`') !== false) {
                return [];
            }
            if (strpos($sql, 'FROM `fa_product_attribute_assignments`') !== false) {
                return [];
            }
            if (strpos($sql, 'FROM `fa_prices`') !== false) {
                return [['stock_id' => 'P', 'sales_type_id' => 1, 'curr_abrev' => 'USD', 'price' => '9.99']];
            }
            if (strpos($sql, 'FROM `fa_purch_data`') !== false) {
                return [['stock_id' => 'P', 'supplier_id' => 2, 'price' => '5.00']];
            }
            if (strpos($sql, 'FROM `fa_product_media_attachments`') !== false) {
                return [['id' => 9, 'stock_id' => 'P', 'url' => 'https://example.com/a', 'description' => 'A']];
            }
            if (strpos($sql, "FROM `fa_product_media`") !== false) {
                return [['id' => 3, 'stock_id' => 'P', 'url' => 'https://img/x.jpg', 'media_type' => 'image']];
            }
            return [];
        });
        $db->method('execute')->willReturnCallback(function ($sql) use (&$executed) {
            $executed[] = $sql;
            return true;
        });

        return [new CreateChildProductAction($variationsDao, $coreDao, $combosDao, $db), $db];
    }
}
