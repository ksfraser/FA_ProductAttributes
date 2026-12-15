<?php

namespace Ksfraser\FA_ProductAttributes\Test\UI;

use Ksfraser\FA_ProductAttributes\Variations\UI\VariationActionButtons;
use PHPUnit\Framework\TestCase;

class VariationActionButtonsTest extends TestCase
{
    public function testRenderShowsCloneCheckboxesBetweenButtons(): void
    {
        $ui = new VariationActionButtons();

        ob_start();
        $ui->render(true, true);
        $html = ob_get_clean();

        $this->assertStringContainsString('name="generate_combos"', $html);
        $this->assertStringContainsString('name="create_child_product"', $html);
        $this->assertStringContainsString('name="clone_sales_price"', $html);
        $this->assertStringContainsString('name="clone_purchase_data"', $html);
        $this->assertStringContainsString('name="clone_urls"', $html);
        $this->assertStringContainsString('name="clone_media"', $html);

        $this->assertLessThan(strpos($html, 'name="clone_sales_price"'), strpos($html, 'name="generate_combos"'));
        $this->assertLessThan(strpos($html, 'name="create_child_product"'), strpos($html, 'name="clone_media"'));
    }

    public function testRenderDoesNotRenderWhenNotParentContext(): void
    {
        $ui = new VariationActionButtons();
        ob_start();
        $ui->render(false, true);
        $html = ob_get_clean();
        $this->assertSame('', $html);
    }
}
