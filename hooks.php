<?php

use Ksfraser\FA_ProductAttributes\Dao\ProductAttributesDao;
use Ksfraser\FA_ProductAttributes\Dao\ShippingAttributesDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductIdentifiersDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductLifecycleDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductMediaDao;
use Ksfraser\FA_ProductAttributes\Dao\MediaAttachmentsDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductWarrantyDao;
use Ksfraser\FA_ProductAttributes\Dao\LifecycleFlagDefsDao;
use Ksfraser\FA_ProductAttributes\Dao\IdentifierLookupsDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductTagsDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductCustomAttributesDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductModifiersDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductFulfillmentDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductCategoryHierarchyDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductShippingClassesDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductCartRulesDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductRelatedProductsDao;
use Ksfraser\FA_ProductAttributes\Dao\RelationshipsDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductMeasurementUnitsDao;
use Ksfraser\FA_ProductAttributes\Handler\ProductAttributesHandler;
use Ksfraser\FA_ProductAttributes\Plugin\PluginLoader;
use Ksfraser\FA_ProductAttributes\Service\ProductAttributesService;
use Ksfraser\FA_ProductAttributes\Tabs\AttributesTab;
use Ksfraser\FA_ProductAttributes\Tabs\ShippingTab;
use Ksfraser\FA_ProductAttributes\Tabs\IdentifiersTab;
use Ksfraser\FA_ProductAttributes\Tabs\LifecycleTab;
use Ksfraser\FA_ProductAttributes\Tabs\MediaTab;
use Ksfraser\FA_ProductAttributes\Tabs\UrlsTab;
use Ksfraser\FA_ProductAttributes\Tabs\WarrantyTab;
use Ksfraser\FA_ProductAttributes\Tabs\VariationsTab;
use Ksfraser\FA_ProductAttributes\Tabs\TagsTab;
use Ksfraser\FA_ProductAttributes\Tabs\RelationshipsTab;
use Ksfraser\FA_ProductAttributes\Variations\Dao\VariationsDao;
use FrontAccounting\ProductAttributes\Variations\Service\FrontAccountingVariationService;
use Ksfraser\ModulesDAO\Db\FrontAccountingDbAdapter;
use FrontAccounting\ProductAttributes\Plugin\TabRegistry;
use Ksfraser\FA_ProductAttributes\Install\ItemsPhpTabHookPatcher;

if (!class_exists('hooks')) {
ini_set('log_errors', '1');
ini_set('ignore_repeated_errors', '0');
ini_set('display_errors', 'stderr');
ini_set('error_log', '/tmp/pa_err.log');
$_prevExc = set_exception_handler(function ($e) use (&$_prevExc) {
    file_put_contents('/tmp/pa_exc.log', date('c') . ' EXC ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString() . "\n---\n", FILE_APPEND);
    if (is_callable($_prevExc)) { return call_user_func($_prevExc, $e); }
    return null;
});

    class hooks
    {
    }
}

if (!defined('FA_PRODUCT_ATTRIBUTES_HOOKS_LOADED')) {
    define('FA_PRODUCT_ATTRIBUTES_HOOKS_LOADED', true);
}

if (!defined('SS_PRODUCT_ATTRIBUTES')) {
    define('SS_PRODUCT_ATTRIBUTES', 115 << 8);
}

if (!defined('SS_FA_ProductAttributes')) {
    define('SS_FA_ProductAttributes', SS_PRODUCT_ATTRIBUTES);
}

if (!defined('SA_PRODUCT_ATTRIBUTES')) {
    define('SA_PRODUCT_ATTRIBUTES', SS_PRODUCT_ATTRIBUTES | 1);
}

if (!defined('SA_FA_ProductAttributes')) {
    define('SA_FA_ProductAttributes', SA_PRODUCT_ATTRIBUTES);
}

class hooks_FA_ProductAttributes extends hooks
{
    /** @var string */
    var $module_name = 'FA_ProductAttributes';

    public function __construct()
    {
        $this->load_autoloader();
    }

    public function install_options($app)
    {
        global $path_to_root;

        switch ($app->id) {
            case 'stock':
                // All admin screens live in the single consolidated Product
                // Attributes hub (see public/index.php); the former Lifecycle
                // Flags and Brands / Manufacturers pages redirect here.
                $app->add_rapp_function(
                    2,
                    _('Product Attributes'),
                    $path_to_root . '/modules/' . $this->module_name . '/public/index.php',
                    'SA_OPEN'
                );
                break;
        }
    }

    public function install_access()
    {
        $security_areas = array(
            'SA_PRODUCT_ATTRIBUTES' => array(SS_PRODUCT_ATTRIBUTES | 1, _('Product Attributes')),
            'SA_FA_ProductAttributes' => array(SS_PRODUCT_ATTRIBUTES | 1, _('Product Attributes')),
        );
        $security_sections = array(
            SS_PRODUCT_ATTRIBUTES => _('Product Attributes'),
        );

        return array($security_areas, $security_sections);
    }

    public function activate()
    {
        $this->register_hooks();
        return true;
    }

    public function activate_extension($company, $check_only = true)
    {
        if (!$this->ksf_fa_common_available()) {
            echo '<div class="alert alert-warning">' . _('FA_ProductAttributes depends on the ksf-fa-common Composer package, which is not installed. Run composer install/update for this module, then re-activate FA_ProductAttributes.') . '</div>';
            return false;
        }

        if (!$check_only) {
            $this->register_hooks();
        }

        $updates = array();

        $sqlDir = __DIR__ . '/sql';
        $files = array(
            '01_product_attribute_categories.sql',
            '02_product_attribute_values.sql',
            '03_product_attribute_assignments.sql',
            '04_product_attribute_category_assignments.sql',
            '05_product_hierarchy.sql',
            '06_product_shipping_attributes.sql',
            '07_product_identifiers.sql',
            '08_product_lifecycle.sql',
            '09_product_tags.sql',
            '10_product_tag_assignments.sql',
            '11_product_media.sql',
            '12_product_media_variation_links.sql',
            '13_product_media_attachments.sql',
            '14_product_warranty.sql',
            '15_product_lifecycle_flag_defs.sql',
            '16_product_lifecycle_flag_assignments.sql',
            '17_lifecycle_flag_defs_seed.sql',
            '18_product_identifier_lookups.sql',
            '19_product_attribute_categories_seed.sql',
            '20_product_custom_attributes.sql',
            '21_product_modifier_lists.sql',
            '22_product_modifiers.sql',
            '23_product_modifier_list_assignments.sql',
            '24_product_fulfillment.sql',
            '25_product_category_hierarchy.sql',
            '26_product_shipping_classes.sql',
            '27_product_cart_rules.sql',
            '28_product_related_products.sql',
            '29_product_measurement_units.sql',
            '30_product_attribute_extras.sql',
            '31_product_variation_combos.sql',
            '32_widen_stock_id.sql',
            '33_product_condition_defs.sql',
            '34_product_condition_assignments.sql',
            '35_product_condition_defs_seed.sql',
            '36_product_variation_suggestions.sql',
        );

        foreach ($files as $file) {
            if (file_exists($sqlDir . '/' . $file)) {
                if ($file === '30_product_attribute_extras.sql') {
                    // Probe on the first upgraded column: the ALTERs run once on
                    // existing installs; fresh installs already get the columns
                    // from base schema files 02/03/06 so this file is skipped.
                    $updates[$file] = array('product_attribute_values', 'color');
                } else {
                    $updates[$file] = array($this->module_name);
                }
            }
        }

        if (!empty($updates)) {
            $dbOk = $this->update_databases($company, $updates, $check_only);
            if (!$dbOk) {
                return false;
            }
            if ($check_only) {
                return true; // schema check passed; no file mutations on dry run
            }
        }

        if (!$check_only) {
            // Ensure FA core inventory/manage/items.php invokes the module's
            // host hooks (item_display_tab_headers / item_display_tab_content /
            // post_item_write / pre_item_delete). Idempotent: already-patched
            // files are a no-op. Never fatal — the tabs degrade by hiding.
            try {
                $patchResult = (new ItemsPhpTabHookPatcher())->ensurePatched();
                @file_put_contents('/tmp/pa_items_patch.log', date('c') . ' ' . json_encode($patchResult) . "\n", FILE_APPEND);
            } catch (\Throwable $e) {
                @file_put_contents('/tmp/pa_items_patch.log', date('c') . ' PATCH ERROR ' . $e->getMessage() . "\n", FILE_APPEND);
            }
        }

        return true;
    }

    public function deactivate()
    {
        unset($GLOBALS['fa_product_attributes_services_cache']);
        $GLOBALS['fa_product_attributes_tab_registry'] = null;
        return true;
    }

    public function register_hooks()
    {
        // FA hook_invoke_all() calls hook methods directly on this class.
    }

    public function item_display_tab_headers($tabs, $stockId = '')
    {
        if (!$this->ksf_fa_common_available()) {
            $this->render_missing_dependency_error();
            return $tabs;
        }

        if ($this->can_check_access() && !$this->has_product_attributes_access()) {
            return $tabs;
        }

        $resolvedStockId = $stockId;
        if ($resolvedStockId === '' && isset($_POST['stock_id'])) {
            $resolvedStockId = (string)$_POST['stock_id'];
        }

        if (is_object($tabs) && method_exists($tabs, 'createTab')) {
            foreach ($this->get_tab_registry()->getAvailableTabs((string)$resolvedStockId) as $tab) {
                $tabs->createTab($tab->getTabKey(), $tab->getTabLabel());
            }
            return $tabs;
        }

        if (!is_array($tabs)) {
            return $tabs;
        }

        foreach ($this->get_tab_registry()->getAvailableTabs((string)$resolvedStockId) as $tab) {
            $tabs[$tab->getTabKey()] = array(
                $tab->getTabLabel(),
                $resolvedStockId
            );
        }

        return $tabs;
    }

    public function item_display_tab_content($stockId = '', $selectedTab = '')
    {
        $this->load_plugins_on_demand();

        if (!$this->ksf_fa_common_available()) {
            $this->render_missing_dependency_error();
            return false;
        }

        if ($this->can_check_access() && !$this->has_product_attributes_access()) {
            return false;
        }

        $resolvedStockId = $stockId;
        if ($resolvedStockId === '' && isset($_POST['stock_id'])) {
            $resolvedStockId = (string)$_POST['stock_id'];
        }

        $tab = $this->get_tab_registry()->getTab((string)$selectedTab);
        if ($tab !== null) {
            $tab->renderTabContent((string)$resolvedStockId);
            return true;
        }

        return false;
    }

    public function post_item_write($itemData, $stockId = '')
    {
        $this->load_plugins_on_demand();

        if (!$this->ksf_fa_common_available()) {
            $this->render_missing_dependency_error();
            return is_array($itemData) ? $itemData : array();
        }

        if ($this->can_check_access() && !$this->has_product_attributes_access()) {
            return is_array($itemData) ? $itemData : array();
        }

        if (!is_array($itemData)) {
            $itemData = array();
        }

        if ($stockId === '' && isset($itemData['stock_id'])) {
            $stockId = (string)$itemData['stock_id'];
        }

        foreach ($this->get_tab_registry()->getAll() as $tab) {
            if ($tab instanceof \FrontAccounting\ProductAttributes\Plugin\ProductAttributeTabInterface) {
                $tab->handleSave((string)$stockId, $_POST);
            }
        }

        return $itemData;
    }

    public function pre_item_delete($stockId = '')
    {
        $this->load_plugins_on_demand();

        if (!$this->ksf_fa_common_available()) {
            $this->render_missing_dependency_error();
            return null;
        }

        if ($this->can_check_access() && !$this->has_product_attributes_access()) {
            return null;
        }

        foreach ($this->get_tab_registry()->getAll() as $tab) {
            // Parent-with-children guard (issue #53): refuse to delete a product
            // that still has variation children BEFORE any tab cleanup runs. FA's
            // own check_usage() only guards items with transactions/foreign codes,
            // so this is what keeps generated children from being orphaned. The
            // nothing here may throw AFTER cleanup, so the guard must come first.
            if ($tab instanceof \Ksfraser\FA_ProductAttributes\Tabs\VariationsTab) {
                $tab->assertDeletable((string)$stockId);
            }

            if ($tab instanceof \FrontAccounting\ProductAttributes\Plugin\ProductAttributeTabInterface) {
                $tab->handleDelete((string)$stockId);
            }
        }

        return null;
    }

    /**
     * Responder: is this stock item a variation (has a parent product)?
     *
     * @param string $stockId FA stock_id
     * @return bool True when the item is a variation child.
     * @since 1.1.0
     */
    public function is_variation(string $stockId): bool
    {
        if (!$this->ksf_fa_common_available()) {
            $this->render_missing_dependency_error();
            return false;
        }

        $stockId = trim((string)$stockId);
        if ($stockId === '') {
            return false;
        }

        $services = $this->get_services();
        $variationsDao = $services['variations_dao'] ?? null;
        if ($variationsDao === null || !method_exists($variationsDao, 'isVariation')) {
            return false;
        }

        return (bool)$variationsDao->isVariation($stockId);
    }

    /**
     * Responder: is this stock item a variation parent (has child variations)?
     *
     * @param string $stockId FA stock_id
     * @return bool True when the item has variation children.
     * @since 1.1.0
     */
    public function is_variation_parent(string $stockId): bool
    {
        if (!$this->ksf_fa_common_available()) {
            $this->render_missing_dependency_error();
            return false;
        }

        $stockId = trim((string)$stockId);
        if ($stockId === '') {
            return false;
        }

        $services = $this->get_services();
        $db = $services['db'] ?? null;
        if ($db === null) {
            return false;
        }

        $p = $db->getTablePrefix();
        $result = $db->query(
            "SELECT COUNT(*) as cnt FROM `{$p}product_attribute_assignments`
             WHERE parent_stock_id = :stock
               AND parent_stock_id IS NOT NULL
               AND parent_stock_id != ''",
            ['stock' => $stockId]
        );

        return (int)($result[0]['cnt'] ?? 0) > 0;
    }

    /**
     * Return module capabilities for inter-module queries.
     *
     * @param array &$data Receives capabilities
     * @param array|null $opts Options
     * @return mixed
     * @since 1.1.0
     */
    public function getModuleCapabilities(&$data, $opts = null)
    {
        $data['capabilities'] = [
            'product_attributes',
            'variable_products',
            'product_variations',
        ];
        return $data;
    }

    /**
     * Check whether this module has a specific capability.
     *
     * @param array &$data Result (has_capability => bool)
     * @param array|null $opts Must include 'capability' key
     * @return mixed
     * @since 1.1.0
     */
    public function hasCapability(&$data, $opts = null)
    {
        $capability = $opts['capability'] ?? '';
        $capabilities = [
            'product_attributes',
            'variable_products',
            'product_variations',
        ];
        $data['has_capability'] = in_array($capability, $capabilities, true);
        $data['module'] = $this->module_name;
        return $data['has_capability'];
    }

    /**
     * Generic capability request responder.
     *
     * Supports 'capabilities', 'constants', and 'has:<capability>'.
     * Returns null for unknown request types so hook_invoke_first() can
     * chain to the next module.
     *
     * @param array &$data Result bucket (by reference)
     * @param array|null $opts Options (request)
     * @return mixed Result of the requested operation or null
     * @since 1.1.0
     */
    public function respondToCapabilityRequest(&$data, $opts = null)
    {
        $request = isset($opts['request']) ? $opts['request']
            : (isset($data['request']) ? $data['request'] : 'capabilities');

        $data['request'] = $request;
        $data['module'] = $this->module_name;

        if (strpos($request, 'has:') === 0) {
            return $this->hasCapability($data, array('capability' => substr($request, 4)));
        }

        switch ($request) {
            case 'capabilities':
                return $this->getModuleCapabilities($data, $opts);
            case 'constants':
                $data['constants'] = array(
                    'MODULE_NAME' => $this->module_name,
                    'VERSION'     => $this->version,
                );
                return $data;
            case 'get_product_identifiers':
                return $this->get_product_identifiers($data, $opts);
            case 'get_brand_name':
                return $this->get_brand_name($data, $opts);
            case 'variation_suggestions':
                $data['available'] = true;
                $data['module'] = $this->module_name;
                $data['scores'] = [
                    'stock_id' => 'similar_text/soundex',
                    'short_desc' => 'similar_text',
                    'long_desc' => 'similar_text',
                    'llm' => 'optional via ksf_FA_LLM ask_llm hook (score #4)',
                ];
                $data['admin_page'] = $GLOBALS['path_to_root'] . '/modules/' . $this->module_name . '/public/variation-suggestions.php';
                return $data;
            default:
                $data['error'] = 'Unknown request type: ' . $request;
                return null;
        }
    }

    private function load_autoloader()
    {
        // Load vendor autoloader (preferred path).
        $autoloadPath = __DIR__ . '/vendor/autoload.php';
        if (is_file($autoloadPath)) {
            require_once $autoloadPath;
            return;
        }

        // Vendor not installed — run composer install directly (avoids
        // loading ComposerDependencies from ksf_FA_Common which conflicts
        // with the same FQCN registered by our own PSR-4 autoloader).
        $composerPath = __DIR__ . '/composer.json';
        if (!is_file($composerPath)) {
            return;
        }

        $prevCwd = getcwd();
        chdir(__DIR__);
        $output = [];
        $returnCode = 0;
        exec('composer install --no-dev --no-interaction --prefer-dist 2>&1', $output, $returnCode);
        if (is_string($prevCwd) && $prevCwd !== '') {
            @chdir($prevCwd);
        }

        if (is_file($autoloadPath)) {
            require_once $autoloadPath;
        }
    }

    private function load_plugins_on_demand()
    {
        if (class_exists(PluginLoader::class)) {
            PluginLoader::getInstance()->loadPluginsOnDemand();
        }
    }

    private function get_tab_registry(): TabRegistry
    {
        if (isset($GLOBALS['fa_product_attributes_tab_registry'])
            && $GLOBALS['fa_product_attributes_tab_registry'] instanceof TabRegistry) {
            return $GLOBALS['fa_product_attributes_tab_registry'];
        }

        $services = $this->get_services();
        $registry = new TabRegistry();

        $registry->register(new AttributesTab($services['service'], $services['handler']));
        $registry->register(new ShippingTab($services['shipping_dao']));
        $registry->register(new IdentifiersTab($services['identifiers_dao'], $services['identifier_lookups_dao']));
        $registry->register(new LifecycleTab($services['lifecycle_dao'], $services['lifecycle_flag_defs_dao'], $services['dao']));
        $registry->register(new MediaTab($services['media_dao']));
        $registry->register(new UrlsTab($services['media_attachments_dao']));
        $registry->register(new WarrantyTab($services['warranty_dao']));
        $registry->register(new VariationsTab($services['variations_dao'], $services['dao'], $services['db']));
        $registry->register(new TagsTab($services['dao'], $services['tags_dao']));
$registry->register(new RelationshipsTab($services['relationships_dao']));

        $GLOBALS['fa_product_attributes_tab_registry'] = $registry;
        return $registry;
    }

    /**
     * Guard: every items.php hook that builds the tab registry requires the
     * shared ksf-fa-common contracts (KsfCommon\Plugin\PluginRegistry and
     * AbstractPlugin, base classes of the core TabRegistry/tabs).
     *
     * These classes ship in the composer package ksfraser/ksf-fa-common and are
     * resolved from this module's vendor autoload (the ksf_FA_Common module is
     * a no-op shell and provides no loader any more). Probe with class_exists
     * so we degrade to a visible warning instead of a fatal when the package
     * is missing or the autoloader was not (re)generated.
     */
    private function ksf_fa_common_available()
    {
        return class_exists('KsfCommon\\Plugin\\PluginRegistry')
            && class_exists('KsfCommon\\Plugin\\AbstractPlugin');
    }

    private function render_missing_dependency_error()
    {
        $msg = _('FA_ProductAttributes is disabled: the ksf-fa-common package is not installed or its autoloader was not (re)generated. '
            . 'Run composer install / composer update for this module, then re-activate FA_ProductAttributes. '
            . 'Product attribute tabs are hidden until then.');

        if (function_exists('display_error')) {
            display_error($msg, true);
            return;
        }

        echo '<div class="alert alert-warning">' . htmlspecialchars($msg) . '</div>';
    }

    private function can_check_access()
    {
        return function_exists('user_check_access');
    }

    private function has_product_attributes_access()
    {
        global $security_areas;

        if (!isset($security_areas['SA_PRODUCT_ATTRIBUTES'])
            && !isset($security_areas['SA_FA_ProductAttributes'])) {
            return true;
        }

        $hasAccess = false;
        if (isset($security_areas['SA_PRODUCT_ATTRIBUTES'])) {
            $hasAccess = $hasAccess || user_check_access('SA_PRODUCT_ATTRIBUTES');
        }
        if (isset($security_areas['SA_FA_ProductAttributes'])) {
            $hasAccess = $hasAccess || user_check_access('SA_FA_ProductAttributes');
        }

        return $hasAccess;
    }

    private function get_services()
    {
        if (isset($GLOBALS['fa_product_attributes_services_cache'])
            && is_array($GLOBALS['fa_product_attributes_services_cache'])
            && isset($GLOBALS['fa_product_attributes_services_cache']['tags_dao'])) {
            return $GLOBALS['fa_product_attributes_services_cache'];
        }

        $tablePrefix = defined('TB_PREF') ? (string)TB_PREF : '0_';
        $db = new FrontAccountingDbAdapter($tablePrefix);
        $dao = new ProductAttributesDao($db);
        $shippingDao = new ShippingAttributesDao($db);
        $identifiersDao = new ProductIdentifiersDao($db);
        $lifecycleDao = new ProductLifecycleDao($db);
        $mediaDao = new ProductMediaDao($db);
        $warrantyDao = new ProductWarrantyDao($db);
        $lifecycleFlagDefsDao = new LifecycleFlagDefsDao($db);
        $mediaAttachmentsDao = new MediaAttachmentsDao($db);
        $tagsDao = new ProductTagsDao($db);
        $identifierLookupsDao = new IdentifierLookupsDao($db);
        $customAttributesDao = new ProductCustomAttributesDao($db);
        $modifiersDao = new ProductModifiersDao($db);
        $fulfillmentDao = new ProductFulfillmentDao($db);
        $categoryHierarchyDao = new ProductCategoryHierarchyDao($db);
        $shippingClassesDao = new ProductShippingClassesDao($db);
        $cartRulesDao = new ProductCartRulesDao($db);
        $relatedProductsDao = new ProductRelatedProductsDao($db);
        $measurementUnitsDao = new ProductMeasurementUnitsDao($db);
        $variationsDao = new VariationsDao($db, $dao);
        $service = new ProductAttributesService($dao, $db);
        $handler = new ProductAttributesHandler($service);

        $GLOBALS['fa_product_attributes_services_cache'] = array(
            'db' => $db,
            'service' => $service,
            'handler' => $handler,
            'dao' => $dao,
            'shipping_dao' => $shippingDao,
            'identifiers_dao' => $identifiersDao,
            'lifecycle_dao' => $lifecycleDao,
            'media_dao' => $mediaDao,
            'media_attachments_dao' => $mediaAttachmentsDao,
            'warranty_dao' => $warrantyDao,
            'lifecycle_flag_defs_dao' => $lifecycleFlagDefsDao,
            'tags_dao' => $tagsDao,
            'identifier_lookups_dao' => $identifierLookupsDao,
            'variations_dao' => $variationsDao,
            'custom_attributes_dao' => $customAttributesDao,
            'modifiers_dao' => $modifiersDao,
            'fulfillment_dao' => $fulfillmentDao,
            'category_hierarchy_dao' => $categoryHierarchyDao,
            'shipping_classes_dao' => $shippingClassesDao,
            'cart_rules_dao' => $cartRulesDao,
            'related_products_dao' => $relatedProductsDao,
        'relationships_dao' => new RelationshipsDao($db),
            'measurement_units_dao' => $measurementUnitsDao,
        );

        return $GLOBALS['fa_product_attributes_services_cache'];
    }

    /**
     * Get product identifiers for a stock item using proper lookup joins.
     *
     * Reads brand, manufacturer, and other identifiers from product_identifiers,
     * joining product_identifier_lookups to resolve brand/manufacturer names
     * from the curated lookup table rather than trusting denormalized names.
     *
     * @param array &$data Result bucket (by reference) - must include 'stock_id'
     * @param array|null $opts Options
     * @return mixed Array of identifier data or null
     * @since 1.1.0
     */
    public function get_product_identifiers(&$data, $opts = null)
    {
        if (!$this->ksf_fa_common_available()) {
            $this->render_missing_dependency_error();
            return null;
        }

        $stockId = $data['stock_id'] ?? $opts['stock_id'] ?? '';
        if ($stockId === '') {
            return null;
        }

        $services = $this->get_services();
        $db = $services['db'] ?? null;
        if ($db === null) {
            return null;
        }

        $p = $db->getTablePrefix();
        $result = $db->query(
            "SELECT i.*, l.name AS brand_lookup_name, l2.name AS manufacturer_lookup_name
             FROM {$p}product_identifiers i
             LEFT JOIN {$p}product_identifier_lookups l ON l.type = 'brand' AND l.name = i.brand
             LEFT JOIN {$p}product_identifier_lookups l2 ON l2.type = 'manufacturer' AND l2.name = i.manufacturer
             WHERE i.stock_id = :stock_id
             LIMIT 1",
            ['stock_id' => $stockId]
        );

        if (empty($result)) {
            return null;
        }

        $row = $result[0];
        $data['stock_id'] = $stockId;
        $data['brand'] = $row['brand_lookup_name'] ?? $row['brand'] ?? '';
        $data['brand_validated'] = $row['brand_lookup_name'] !== null;
        $data['manufacturer'] = $row['manufacturer_lookup_name'] ?? $row['manufacturer'] ?? '';
        $data['manufacturer_validated'] = $row['manufacturer_lookup_name'] !== null;
        $data['upc'] = $row['upc'] ?? '';
        $data['ean'] = $row['ean'] ?? '';
        $data['gtin'] = $row['gtin'] ?? '';
        $data['isbn'] = $row['isbn'] ?? '';
        $data['asin'] = $row['asin'] ?? '';
        $data['mpn'] = $row['mpn'] ?? '';
        $data['internal_barcode'] = $row['internal_barcode'] ?? '';
        $data['supplier_part_no'] = $row['supplier_part_no'] ?? '';
        $data['model_no'] = $row['model_no'] ?? '';

        return $data;
    }

    /**
     * Get the brand name for a stock item via lookup table join.
     *
     * Returns null when the brand name in product_identifiers does not exist
     * in product_identifier_lookups (type='brand'), ensuring we never export
     * a denormalized/orphaned brand name.
     *
     * @param array &$data Result bucket (by reference) - must include 'stock_id'
     * @param array|null $opts Options
     * @return mixed Brand name string or null
     * @since 1.1.0
     */
    public function get_brand_name(&$data, $opts = null)
    {
        if (!$this->ksf_fa_common_available()) {
            $this->render_missing_dependency_error();
            return null;
        }

        $stockId = $data['stock_id'] ?? $opts['stock_id'] ?? '';
        if ($stockId === '') {
            return null;
        }

        $services = $this->get_services();
        $db = $services['db'] ?? null;
        if ($db === null) {
            return null;
        }

        $p = $db->getTablePrefix();
        $result = $db->query(
            "SELECT l.name AS brand_name
             FROM {$p}product_identifiers i
             INNER JOIN {$p}product_identifier_lookups l ON l.type = 'brand' AND l.name = i.brand
             WHERE i.stock_id = :stock_id
             LIMIT 1",
            ['stock_id' => $stockId]
        );

        if (empty($result)) {
            return null;
        }

        $data['brand'] = $result[0]['brand_name'] ?? '';
        return $data['brand'];
    }
}
