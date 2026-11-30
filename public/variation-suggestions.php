<?php
/**
 * Variation similarity suggestions admin page.
 *
 * Scores product pairs within a category (stock_id / short desc / long desc,
 * plus optional LLM score #4) and lists pending candidates for admin review:
 * accept / reject / false positive. Accepted links can later be promoted into
 * product_attribute_assignments / product_hierarchy by the Variations tab.
 *
 * @package FA_ProductAttributes
 */

use Ksfraser\FA_ProductAttributes\Service\VariationSimilarityService;

$path_to_root = '../..';

require_once $path_to_root . '/includes/session.inc';
require_once $path_to_root . '/includes/ui.inc';
require_once __DIR__ . '/../vendor/autoload.php';

if (!function_exists('user_check_access') || !user_check_access('SA_PRODUCT_ATTRIBUTES')) {
    display_error(_('You do not have permission to view Product Attributes.'));
    exit;
}

$tablePrefix = defined('TB_PREF') ? (string)TB_PREF : '0_';
$db = new \Ksfraser\ModulesDAO\Db\FrontAccountingDbAdapter($tablePrefix);
$service = new VariationSimilarityService($db);

$msg = '';

// Save separator preference
if (isset($_POST['save_separator'])) {
    $sep = $_POST['attr_separator'] ?? '-';
    if ($service->setAttrSeparator($sep)) {
        $msg = _('Attribute separator saved: ') . htmlspecialchars($sep);
    } else {
        display_error(_('Invalid separator. Use a single non-alphanumeric character (e.g. -, _, ., /, \\, |, :, +).'));
    }
}

if (isset($_POST['run_scoring'])) {
    $catId = (int)($_POST['category_id'] ?? 0);
    $threshold = (float)($_POST['threshold'] ?? 70.0);
    if ($catId > 0) {
        $candidates = $service->scoreCategory($catId, $threshold);
        $inserted = $service->persistSuggestions($catId, $candidates);
        $msg = _('Scored ') . count($candidates) . _(' candidate pairs; ') . $inserted . _(' new suggestions saved.');
    } else {
        $msg = _('Please select a category.');
    }
}

if (isset($_POST['review_suggestion'])) {
    $id = (int)($_POST['suggestion_id'] ?? 0);
    $status = $_POST['status'] ?? 'rejected';
    $notes = $_POST['review_notes'] ?? null;
    $reviewer = $_SESSION['user'] ?? 'admin';
    if ($service->reviewSuggestion($id, $status, $reviewer, $notes)) {
        $msg = _('Suggestion reviewed.');
    } else {
        $msg = _('Failed to review suggestion.');
    }
}

if (isset($_POST['enable_llm_scoring'])) {
    $service->setLlmScoringEnabled(true);
    $msg = _('LLM scoring (score #4) enabled.');
}

if (isset($_POST['disable_llm_scoring'])) {
    $service->setLlmScoringEnabled(false);
    $msg = _('LLM scoring disabled.');
}

$cats = $db->query("SELECT category_id, name FROM {$tablePrefix}stock_category ORDER BY name");
$llmEnabled = $service->isLlmScoringEnabled();
$pending = $service->listSuggestions(null, 'pending');

page(_('Variation Suggestions'), false, false, '', '');

if ($msg !== '') {
    display_notification($msg);
}

start_table(TABLESTYLE);
table_section_title(_('Run Similarity Scoring'));

start_form();
echo "<tr><td class='label'>" . _('Category:') . "</td><td>";
echo '<select name="category_id">';
echo '<option value="">' . _('-- select category --') . '</option>';
foreach ($cats as $c) {
    echo "<option value='{$c['category_id']}'>{$c['name']}</option>";
}
echo '</select></td></tr>';

text_row(_('Score threshold (0-100):'), 'threshold', '70', 10, 5);

$sep = $service->getAttrSeparator();
echo "<tr><td class='label'>" . _('Attribute separator:') . "</td><td>";
echo '<input type="text" name="attr_separator" value="' . htmlspecialchars($sep) . '" size="5" maxlength="1">';
echo '<span style="color:#999;font-size:11px;"> ' . _('Single char used to split stock_id suffixes (e.g. belt-44 uses "-").') . '</span>';
echo '</td></tr>';

submit_center_first('run_scoring', _('Score & Save Suggestions'));
end_form();

end_table(1);
br();

start_form();
start_table(TABLESTYLE);
table_section_title(_('Attribute Separator'));

text_row(_('Separator character:'), 'attr_separator', $sep, 5, 1);
echo '<span style="color:#999;font-size:11px;"> ' . _('Used to split stock_id into parent + variable parts (e.g. "belt-44" splits on "-"). Change to "_" or "." if your stock_ids use those separators. "/" "\\" "|" ":" "+" are also supported. Must be a single non-alphanumeric character. Cyrillic, German umlauts, and other multibyte UTF-8 characters are supported as separator bytes but may cause issues in URLs, SQL, and file paths—ASCII punctuation is safest.') . '</span>';
submit_center_first('save_separator', _('Save Separator'));
end_form();

end_table(1);
br();

start_table(TABLESTYLE);
table_section_title(_('LLM Scoring (score #4)'));

if ($llmEnabled) {
    label_row(_('LLM scoring:'), '<span style="color:green;">' . _('Enabled') . '</span>');
    echo '<form method="post" style="display:inline;">';
    submit_center_first('disable_llm_scoring', _('Disable LLM Scoring'));
    echo '</form>';
} else {
    label_row(_('LLM scoring:'), '<span style="color:#999;">' . _('Disabled — local scoring only') . '</span>');
    echo '<form method="post" style="display:inline;">';
    submit_center_first('enable_llm_scoring', _('Enable LLM Scoring'));
    echo '</form>';
}
display_note(_('LLM scoring is optional. Enable only after local scores (stock_id / short desc / long desc) have been reviewed and you need a 4th opinion on borderline pairs.'));
end_table(1);
br();

if ($msg !== '') {
    display_notification($msg);
}

start_table(TABLESTYLE);
table_section_title(_('Pending Variation Suggestions'));

if (empty($pending)) {
    echo "<tr><td colspan='9'>" . _('No pending suggestions. Run scoring above to generate candidates.') . "</td></tr>";
} else {
    $th = [
        _('Parent Stock ID'), _('Child Stock ID'), _('Category'),
        _('Stock ID Score'), _('Short Desc Score'), _('Long Desc Score'),
        _('LLM Score'), _('Combined Score'), _('Review'),
    ];
    table_header($th);

    $k = 0;
    foreach ($pending as $s) {
        alt_table_row_color($k);
        label_cell(htmlspecialchars((string)$s['parent_stock_id']));
        label_cell(htmlspecialchars((string)$s['child_stock_id']));
        label_cell((string)$s['category_id']);
        label_cell((string)$s['score_stock_id'] . '%');
        label_cell((string)$s['score_short_desc'] . '%');
        label_cell((string)$s['score_long_desc'] . '%');
        $llmVal = $s['score_llm'] === null ? '-' : (string)$s['score_llm'] . '%';
        label_cell($llmVal);
        label_cell('<strong>' . (string)$s['combined_score'] . '%</strong>');

        echo '<td>';
        echo '<form method="post" style="display:inline;margin:0;">';
        echo '<input type="hidden" name="review_suggestion" value="1">';
        echo '<input type="hidden" name="suggestion_id" value="' . (int)$s['id'] . '">';
        echo '<input type="hidden" name="status" value="accepted">';
        echo '<input type="submit" value="' . _('Accept') . '" style="font-size:10px;padding:2px 6px;background:#d4edda;color:#155724;border:1px solid #c3e6cb;border-radius:3px;">';
        echo '</form> ';
        echo '<form method="post" style="display:inline;margin:0;">';
        echo '<input type="hidden" name="review_suggestion" value="1">';
        echo '<input type="hidden" name="suggestion_id" value="' . (int)$s['id'] . '">';
        echo '<input type="hidden" name="status" value="rejected">';
        echo '<input type="submit" value="' . _('Reject') . '" style="font-size:10px;padding:2px 6px;background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;border-radius:3px;">';
        echo '</form> ';
        echo '<form method="post" style="display:inline;margin:0;">';
        echo '<input type="hidden" name="review_suggestion" value="1">';
        echo '<input type="hidden" name="suggestion_id" value="' . (int)$s['id'] . '">';
        echo '<input type="hidden" name="status" value="false_positive">';
        echo '<input type="submit" value="' . _('False Positive') . '" style="font-size:10px;padding:2px 6px;background:#fff3cd;color:#856404;border:1px solid #ffeeba;border-radius:3px;">';
        echo '</form>';
        echo '</td>';
        end_row();
        $k = 1 - $k;
    }
}
end_table(1);

page_end();
