<?php

namespace Ksfraser\FA_ProductAttributes\Actions;

use Ksfraser\FA_ProductAttributes\Dao\ProductAttributesDao;
use Ksfraser\FA_ProductAttributes\Dao\ShippingAttributesDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductIdentifiersDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductLifecycleDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductTagsDao;
use Ksfraser\FA_ProductAttributes\Dao\ProductMediaDao;
use Ksfraser\FA_ProductAttributes\Variations\Dao\VariationsDao;
use Ksfraser\FA_ProductAttributes\Actions\CloneShippingToVariationsAction;
use Ksfraser\FA_ProductAttributes\Variations\Actions\AssignParentAction;
use Ksfraser\FA_ProductAttributes\Variations\Actions\CreateMissingVariationsAction;
use Ksfraser\FA_ProductAttributes\Variations\Actions\MakeInactiveAction;
use Ksfraser\FA_ProductAttributes\Variations\Actions\ReactivateVariationsAction;
use Ksfraser\ModulesDAO\Db\DbAdapterInterface;

/**
 * Single Responsibility: Dispatches form POST actions to the correct Action class.
 *
 * Maps action name strings → action handler instances.
 */
class ActionHandler
{
    /** @var VariationsDao */
    private $variationsDao;

    /** @var ProductAttributesDao */
    private $productAttributesDao;

    /** @var ShippingAttributesDao */
    private $shippingAttributesDao;

    /** @var ProductIdentifiersDao|null */
    private $identifiersDao;

    /** @var ProductLifecycleDao|null */
    private $lifecycleDao;

    /** @var ProductTagsDao|null */
    private $tagsDao;

    /** @var ProductMediaDao|null */
    private $mediaDao;

    /** @var DbAdapterInterface */
    private $dbAdapter;

    public function __construct(
        VariationsDao        $variationsDao,
        ProductAttributesDao $productAttributesDao,
        DbAdapterInterface   $dbAdapter,
        ?ShippingAttributesDao  $shippingAttributesDao = null,
        ?ProductIdentifiersDao  $identifiersDao        = null,
        ?ProductLifecycleDao    $lifecycleDao          = null,
        ?ProductTagsDao         $tagsDao               = null,
        ?ProductMediaDao        $mediaDao              = null
    ) {
        $this->variationsDao         = $variationsDao;
        $this->productAttributesDao  = $productAttributesDao;
        $this->dbAdapter             = $dbAdapter;
        $this->shippingAttributesDao = $shippingAttributesDao;
        $this->identifiersDao        = $identifiersDao;
        $this->lifecycleDao          = $lifecycleDao;
        $this->tagsDao               = $tagsDao;
        $this->mediaDao              = $mediaDao;
    }

    /**
     * Dispatch an action by name.
     *
     * @param string              $action   The action identifier (e.g. 'upsert_category')
     * @param array<string, mixed> $postData POST data from the request
     * @return string|null Result message, or null if action is unknown or threw an exception
     */
    public function handle(string $action, array $postData): ?string
    {
        try {
            $payload = ['action' => $action, 'post' => $postData];
            $isSave = (strpos($action, 'upsert_') === 0 || strpos($action, 'add_') === 0 || strpos($action, 'update_') === 0
                || strpos($action, 'set_') === 0 || strpos($action, 'generate_') === 0 || strpos($action, 'create_') === 0
                || strpos($action, 'clone_') === 0 || strpos($action, 'assign_') === 0 || strpos($action, 'remove_') === 0
                || strpos($action, 'delete_') === 0 || strpos($action, 'make_') === 0 || strpos($action, 'reactivate_') === 0);
            if ($isSave && function_exists('hook_invoke_all')) {
                hook_invoke_all('fa_product_attributes_before_save', $payload);
                hook_invoke_all('product_attributes_before_save', $payload);
            }
            switch ($action) {
                case 'upsert_category':
                    $result = (new UpsertCategoryAction($this->variationsDao, $this->dbAdapter))->handle($postData);
                    break;

                case 'delete_category':
                    $result = (new DeleteCategoryAction($this->variationsDao, $this->dbAdapter))->handle($postData);
                    break;

                case 'add_assignment':
                    $result = (new AddAssignmentAction($this->productAttributesDao))->handle($postData);
                    break;

                case 'delete_assignment':
                    $result = (new DeleteAssignmentAction($this->productAttributesDao))->handle($postData);
                    break;

                case 'add_category_assignment':
                    $result = (new AddCategoryAssignmentAction($this->productAttributesDao))->handle($postData);
                    break;

                case 'remove_category_assignment':
                    $result = (new RemoveCategoryAssignmentAction($this->productAttributesDao))->handle($postData);
                    break;

                case 'update_category_assignments':
                    $result = (new UpdateCategoryAssignmentsAction($this->productAttributesDao))->handle($postData);
                    break;

                case 'upsert_value':
                    $result = (new UpsertValueAction($this->productAttributesDao))->handle($postData);
                    break;

                case 'delete_value':
                    $result = (new DeleteValueAction($this->variationsDao, $this->dbAdapter))->handle($postData);
                    break;

                case 'generate_variations':
                    $result = (new GenerateVariationsAction($this->productAttributesDao, $this->dbAdapter, $this->shippingAttributesDao))->handle($postData);
                    break;

                case 'generate_combos':
                    $result = (new GenerateCombosAction(
                        $this->productAttributesDao,
                        new \Ksfraser\FA_ProductAttributes\Variations\Dao\CombosDao($this->dbAdapter),
                        $this->dbAdapter
                    ))->handle($postData);
                    break;

                case 'create_child_product':
                    return (new CreateChildProductAction(
                        $this->variationsDao,
                        $this->productAttributesDao,
                        new \Ksfraser\FA_ProductAttributes\Variations\Dao\CombosDao($this->dbAdapter),
                        $this->dbAdapter
                    ))->handle($postData);

                case 'update_product_types':
                    $result = (new UpdateProductTypesAction($this->productAttributesDao, $this->dbAdapter))->handle($postData);
                    break;

                case 'make_inactive':
                    $result = (new MakeInactiveAction($this->variationsDao, $this->dbAdapter))->handle($postData);
                    break;

                case 'reactivate_variations':
                    $result = (new ReactivateVariationsAction($this->variationsDao, $this->dbAdapter))->handle($postData);
                    break;

                case 'create_missing_variations':
                    $result = (new CreateMissingVariationsAction($this->variationsDao, $this->productAttributesDao, $this->dbAdapter, $this->shippingAttributesDao))->handle($postData);
                    break;

                case 'assign_parent':
                    $result = (new AssignParentAction($this->variationsDao, $this->dbAdapter))->handle($postData);
                    break;

                case 'upsert_shipping_attributes':
                    if ($this->shippingAttributesDao !== null) {
                        $result = (new UpsertShippingAttributesAction($this->shippingAttributesDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'clone_shipping_to_variations':
                    if ($this->shippingAttributesDao !== null) {
                        $result = (new CloneShippingToVariationsAction($this->shippingAttributesDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'upsert_identifiers':
                    if ($this->identifiersDao !== null) {
                        $result = (new UpsertProductIdentifiersAction($this->identifiersDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'clone_identifiers_to_variations':
                    if ($this->identifiersDao !== null) {
                        $result = (new CloneIdentifiersToVariationsAction($this->identifiersDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'upsert_lifecycle':
                    if ($this->lifecycleDao !== null) {
                        $result = (new UpsertProductLifecycleAction($this->lifecycleDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'clone_lifecycle_to_variations':
                    if ($this->lifecycleDao !== null) {
                        $result = (new CloneLifecycleToVariationsAction(
                            $this->lifecycleDao,
                            $this->productAttributesDao
                        ))->handle($postData);
                        break;
                    }
                    return null;

                case 'upsert_tag':
                    if ($this->tagsDao !== null) {
                        $result = (new UpsertTagAction($this->tagsDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'delete_tag':
                    if ($this->tagsDao !== null) {
                        $result = (new DeleteTagAction($this->tagsDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'add_tag_assignment':
                    if ($this->tagsDao !== null) {
                        $result = (new AddTagAssignmentAction($this->tagsDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'remove_tag_assignment':
                    if ($this->tagsDao !== null) {
                        $result = (new RemoveTagAssignmentAction($this->tagsDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'add_product_media':
                    if ($this->mediaDao !== null) {
                        $result = (new AddProductMediaAction($this->mediaDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'delete_product_media':
                    if ($this->mediaDao !== null) {
                        $result = (new DeleteProductMediaAction($this->mediaDao))->handle($postData);
                    break;
                    }
                    return null;

                case 'set_media_variation_links':
                    if ($this->mediaDao !== null) {
                        $result = (new SetMediaVariationLinksAction($this->mediaDao))->handle($postData);
                    break;
                    }
                    return null;

                default:
                    $result = null;
                    break;
            }
        } catch (\Throwable $e) {
            error_log('[FA_ProductAttributes] Action "' . $action . '" failed: ' . $e->getMessage());
            if (function_exists('display_error')) {
                display_error(sprintf(_('Product attribute action "%s" failed: %s'), $action, $e->getMessage()));
            }
            $result = null;
        }

        if ($isSave && function_exists('hook_invoke_all')) {
            $after = ['action' => $action, 'post' => $postData, 'result' => $result];
            hook_invoke_all('fa_product_attributes_after_save', $after);
            hook_invoke_all('product_attributes_after_save', $after);
        }
        return $result;
    }
}
