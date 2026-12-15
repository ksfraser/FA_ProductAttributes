<?php

namespace Ksfraser\FA_ProductAttributes\Variations\UI;

/**
 * Single responsibility: render the variation action button row
 * (Generate Combinations / Create Child Product) for a parent item.
 *
 * Exactly two actions are exposed, per the agreed 2-button design:
 *  1. Generate Combinations  -> GenerateCombosAction  : persist the cartesian pool.
 *  2. Create Child Product   -> CreateChildProductAction : instantiate the pool
 *     into stock_master children (native add_item) + FULL PA-attribute clone.
 * Both are emitted with FA's `ajaxsubmit` class so they dispatch through FA's
 * JsHttpRequest handler (`js/inserts.js:333`) instead of native form
 * submission. That bypasses the polluting of the host items.php form's
 * `target`/`onsubmit` attributes that breaks plain submit buttons, and keeps
 * this tab inside the host form with no nested <form> (see
 * APP_TAB_ARCHITECTURE.md §10). The host form still carries `_tabs_sel` and
 * `stock_id`, so `handlePostActions()` sees the posted button name.
 *
 * No <form> is emitted here.
 */
class VariationActionButtons
{
    /**
     * @param bool $render    Whether the action row should be shown (parent item).
     * @param bool $hasCombos Whether a combination set is persisted for the item.
     *                        Create Child stays disabled without one (#62).
     */
    public function render(bool $render, bool $hasCombos = true): void
    {
        if (!$render) {
            return;
        }

        $disabled = !$hasCombos;

        echo '<p>';
        echo $this->button('generate_combos', _('Generate Combinations'));
        echo '</p>';
        echo '<p>';
        echo $this->checkbox('clone_sales_price', _('Clone Sales Price'));
        echo ' ';
        echo $this->checkbox('clone_purchase_data', _('Clone Purchase Data'));
        echo ' ';
        echo $this->checkbox('clone_urls', _('Clone URLs'));
        echo ' ';
        echo $this->checkbox('clone_media', _('Clone Media'));
        echo '</p>';
        echo '<p>';
        echo $this->button('create_child_product', _('Create Child Product'), $disabled);
        echo '</p>';

        if ($disabled) {
            echo '<p class="pa_btn_hint"><small>' . _('Create Child Product requires a saved combination set — run Generate Combinations first.') . '</small></p>';
        }
    }

    private function checkbox(string $name, string $label): string
    {
        $name = htmlspecialchars($name, ENT_QUOTES);
        $label = htmlspecialchars($this->localise($label), ENT_QUOTES);
        return '<label><input type="checkbox" name="' . $name . '" id="' . $name . '" value="1"> ' . $label . '</label>';
    }

    /**
     * Build a single ajaxsubmit submit button.
     *
     * @param string $name     Button name (also the POST key gating the action).
     * @param string $label    Button label.
     * @param bool   $disabled Render the button disabled (no POST can fire).
     * @return string Button HTML.
     */
    private function button(string $name, string $label, bool $disabled = false): string
    {
        $name  = htmlspecialchars($name, ENT_QUOTES);
        $label = htmlspecialchars($this->localise($label), ENT_QUOTES);

        return '<button class="ajaxsubmit" type="submit" formnovalidate name="' . $name
            . '" id="' . $name . '" value="' . $label . '"' . ($disabled ? ' disabled' : '')
            . '><span>' . $label . '</span></button>';
    }

    /**
     * @param string $message Untranslated message.
     * @return string Translated (or original outside FA).
     */
    private function localise(string $message): string
    {
        return function_exists('_') ? _($message) : $message;
    }
}