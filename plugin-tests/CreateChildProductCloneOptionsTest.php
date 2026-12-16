<?php

namespace Ksfraser\FA_ProductAttributes\Test\Actions;

use Ksfraser\FA_ProductAttributes\Dao\ProductAttributesDao;
use Ksfraser\FA_ProductAttributes\Actions\CreateChildProductAction;
use Ksfraser\FA_ProductAttributes\Variations\Dao\CombosDao;
use Ksfraser\FA_ProductAttributes\Variations\Dao\VariationsDao;
use Ksfraser\ModulesDAO\Db\DbAdapterInterface;
use PHPUnit\Framework\TestCase;

class CreateChildProductCloneOptionsTest extends TestCase
{
    public function testCloneSalesPriceCopiesPricesWhenSelected(): void
    {
        [$action, $db] = $this->makeActionForNewChild([
            ['stock_id' => 'P', 'sales_type_id' => 1, 'curr_abrev' => 'USD', 'price' => '9.99'],
        ], [], [], []);

        $db->expects($this->once())
            ->method('execute')
            ->with($this->stringContains('prices'), $this->callback(function ($params) {
                return ($params['stock_id'] ?? '') === 'P-red' && ($params['price'] ?? '') == '9.99';
            }));

        $action->handle(['stock_id' => 'P', 'clone_sales_price' => '1']);
    }

    public function testDoesNotCloneSalesPriceWhenNotSelected(): void
    {
        [$action, $db] = $this->makeActionForNewChild([
            ['stock_id' => 'P', 'sales_type_id' => 1, 'curr_abrev' => 'USD', 'price' => '9.99'],
        ], [], [], []);

        $db->expects($this->never())
            ->method('execute');

        $action->handle(['stock_id' => 'P']);
    }

    public function testClonePurchaseDataCopiesPurchDataWhenSelected(): void
    {
        [$action, $db] = $this->makeActionForNewChild([], [
            ['stock_id' => 'P', 'supplier_id' => 2, 'price' => '5.00', 'suppliers_uom' => 'ea', 'conversion_factor' => 1, 'supplier_description' => 'd'],
        ], [], []);

        $db->expects($this->once())
            ->method('execute')
            ->with($this->stringContains('purch_data'), $this->callback(function ($params) {
                return ($params['stock_id'] ?? '') === 'P-red' && (int)($params['supplier_id'] ?? 0) === 2;
            }));

        $action->handle(['stock_id' => 'P', 'clone_purchase_data' => '1']);
    }

    public function testCloneUrlsCopiesMediaAttachmentsWhenSelected(): void
    {
        [$action, $db] = $this->makeActionForNewChild([], [], [
            ['id' => 9, 'stock_id' => 'P', 'url' => 'https://example.com/a', 'description' => 'A'],
        ], []);

        $db->expects($this->once())
            ->method('execute')
            ->with($this->stringContains('product_media_attachments'), $this->callback(function ($params) {
                return ($params['stock_id'] ?? '') === 'P-red' && ($params['url'] ?? '') === 'https://example.com/a' && !isset($params['id']);
            }));

        $action->handle(['stock_id' => 'P', 'clone_urls' => '1']);
    }

    public function testCloneMediaCopiesProductMediaWhenSelected(): void
    {
        [$action, $db] = $this->makeActionForNewChild([], [], [], [
            ['id' => 3, 'stock_id' => 'P', 'url' => 'https://img/x.jpg', 'alt_text' => 'x', 'sort_order' => 1, 'media_type' => 'image', 'is_primary' => 1, 'download_url' => null],
        ]);

        $db->expects($this->once())
            ->method('execute')
            ->with($this->stringContains('product_media'), $this->callback(function ($params) {
                return ($params['stock_id'] ?? '') === 'P-red' && ($params['media_type'] ?? '') === 'image' && !isset($params['id']);
            }));

        $action->handle(['stock_id' => 'P', 'clone_media' => '1']);
    }

    public function testCloneProductAttributesSkipsUniqueIdentifierFields(): void
    {
        $variationsDao = $this->createMock(VariationsDao::class);
        $variationsDao->method('getProductParent')->willReturn(null);
        $variationsDao->method('getParentProductData')->willReturn(['stock_id' => 'P', 'description' => 'P']);
        $coreDao = $this->createMock(ProductAttributesDao::class);
        $coreDao->method('getProductParent')->willReturn(null);
        $combosDao = $this->createMock(CombosDao::class);
        $combosDao->method('listCombos')->willReturn([['id' => 1, 'slug_key' => 'red', 'child_stock_id' => null, 'value_set' => [['category_id'=>1,'value_id'=>1,'slug'=>'red']]]]);
        $combosDao->method('listPoolChildStockIds')->willReturn([]);
        $combosDao->method('listChildrenByParent')->willReturn([]);

        $db = $this->createMock(DbAdapterInterface::class);
        $db->method('getTablePrefix')->willReturn('fa_');
        $db->method('query')->willReturnCallback(function ($sql) {
            if (strpos($sql, 'FROM `fa_stock_master`') !== false) return [];
            if (strpos($sql, 'SHOW COLUMNS FROM `fa_product_identifiers`') !== false) {
                return [['Field' => 'stock_id'], ['Field' => 'upc'], ['Field' => 'ean'], ['Field' => 'gtin'], ['Field' => 'isbn'], ['Field' => 'asin'], ['Field' => 'internal_barcode'], ['Field' => 'brand']];
            }
            if (strpos($sql, 'FROM `fa_product_identifiers`') !== false) {
                return [['stock_id' => 'P', 'upc' => 'U', 'ean' => 'E', 'gtin' => 'G', 'isbn' => 'I', 'asin' => 'A', 'internal_barcode' => 'B', 'brand' => 'Acme']];
            }
            return [];
        });
        $db->expects($this->once())->method('execute')
            ->with($this->stringContains('product_identifiers'), $this->callback(function ($params) {
                return ($params['stock_id'] ?? '') === 'P-red'
                    && ($params['brand'] ?? '') === 'Acme'
                    && !array_key_exists('upc', $params)
                    && !array_key_exists('ean', $params)
                    && !array_key_exists('gtin', $params)
                    && !array_key_exists('isbn', $params)
                    && !array_key_exists('asin', $params)
                    && !array_key_exists('internal_barcode', $params);
            }));

        $action = new CreateChildProductAction($variationsDao, $coreDao, $combosDao, $db);
        $action->handle(['stock_id' => 'P']);
    }

    public function testCloneProductAttributesCopiesLifecycleRow(): void
    {
        $variationsDao = $this->createMock(VariationsDao::class);
        $variationsDao->method('getProductParent')->willReturn(null);
        $variationsDao->method('getParentProductData')->willReturn(['stock_id' => 'P', 'description' => 'P']);
        $coreDao = $this->createMock(ProductAttributesDao::class);
        $coreDao->method('getProductParent')->willReturn(null);
        $combosDao = $this->createMock(CombosDao::class);
        $combosDao->method('listCombos')->willReturn([['id' => 1, 'slug_key' => 'red', 'child_stock_id' => null, 'value_set' => [['category_id'=>1,'value_id'=>1,'slug'=>'red']]]]);
        $combosDao->method('listPoolChildStockIds')->willReturn([]);
        $combosDao->method('listChildrenByParent')->willReturn([]);

        $db = $this->createMock(DbAdapterInterface::class);
        $db->method('getTablePrefix')->willReturn('fa_');
        $db->method('query')->willReturnCallback(function ($sql) {
            if (strpos($sql, 'FROM `fa_stock_master`') !== false) return [];
            if (strpos($sql, 'SHOW COLUMNS FROM `fa_product_lifecycle`') !== false) {
                return [
                    ['Field' => 'stock_id'],
                    ['Field' => 'status'],
                    ['Field' => 'available_from'],
                    ['Field' => 'discontinue_on'],
                    ['Field' => 'clearance_note'],
                ];
            }
            if (strpos($sql, 'FROM `fa_product_lifecycle`') !== false) {
                return [[
                    'stock_id' => 'P',
                    'status' => 'active',
                    'available_from' => '2026-01-01',
                    'discontinue_on' => '2026-12-31',
                    'clearance_note' => 'Note',
                ]];
            }
            return [];
        });
        $db->expects($this->once())->method('execute')
            ->with($this->stringContains('product_lifecycle'), $this->callback(function ($params) {
                return ($params['stock_id'] ?? '') === 'P-red'
                    && ($params['available_from'] ?? '') === '2026-01-01'
                    && ($params['discontinue_on'] ?? '') === '2026-12-31'
                    && ($params['clearance_note'] ?? '') === 'Note';
            }));

        $action = new CreateChildProductAction($variationsDao, $coreDao, $combosDao, $db);
        $action->handle(['stock_id' => 'P']);
    }

    /**
     * @return array{0:CreateChildProductAction,1:\PHPUnit\Framework\MockObject\MockObject}
     */
    private function makeActionForNewChild(array $prices, array $purchData, array $urls, array $media): array
    {
        $variationsDao = $this->createMock(VariationsDao::class);
        $variationsDao->method('getProductParent')->willReturn(null);
        $variationsDao->method('getParentProductData')->willReturn(['stock_id' => 'P', 'description' => 'P']);

        $coreDao = $this->createMock(ProductAttributesDao::class);
        $coreDao->method('getProductParent')->willReturn(null);

        $combosDao = $this->createMock(CombosDao::class);
        $combosDao->method('listCombos')->willReturn([
            ['id' => 1, 'slug_key' => 'red', 'child_stock_id' => null, 'value_set' => [['category_id'=>1,'value_id'=>1,'slug'=>'red']]],
        ]);
        $combosDao->method('listPoolChildStockIds')->willReturn([]);
        $combosDao->method('listChildrenByParent')->willReturn([]);

        $db = $this->createMock(DbAdapterInterface::class);
        $db->method('getTablePrefix')->willReturn('fa_');
        $db->method('query')->willReturnCallback(function ($sql) use ($prices, $purchData, $urls, $media) {
            if (strpos($sql, 'SHOW COLUMNS FROM `fa_product_media_attachments`') !== false) {
                return [['Field' => 'id'], ['Field' => 'stock_id'], ['Field' => 'url'], ['Field' => 'description'], ['Field' => 'created_date'], ['Field' => 'updated_ts']];
            }
            if (strpos($sql, 'SHOW COLUMNS FROM `fa_product_media`') !== false) {
                return [['Field' => 'id'], ['Field' => 'stock_id'], ['Field' => 'url'], ['Field' => 'alt_text'], ['Field' => 'sort_order'], ['Field' => 'media_type'], ['Field' => 'is_primary'], ['Field' => 'download_url'], ['Field' => 'updated_ts']];
            }
            if (strpos($sql, 'FROM `fa_stock_master`') !== false) return [];
            if (strpos($sql, 'FROM `fa_product_attribute_assignments`') !== false) return [];
            if (strpos($sql, 'FROM `fa_prices`') !== false) return $prices;
            if (strpos($sql, 'FROM `fa_purch_data`') !== false) return $purchData;
            if (strpos($sql, 'FROM `fa_product_media_attachments`') !== false) return $urls;
            if (strpos($sql, "FROM `fa_product_media`") !== false) return $media;
            return [];
        });

        return [new CreateChildProductAction($variationsDao, $coreDao, $combosDao, $db), $db];
    }
}
