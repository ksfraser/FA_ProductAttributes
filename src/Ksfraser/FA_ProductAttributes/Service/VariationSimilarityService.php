<?php
declare(strict_types=1);

namespace Ksfraser\FA_ProductAttributes\Service;

use Ksfraser\ModulesDAO\Db\DbAdapterInterface;

/**
 * Similarity scoring for reverse-engineering variable-product relationships.
 *
 * Score #1: stock_id similarity   (similar_text / soundex)
 * Score #2: short description similarity  (similar_text)
 * Score #3: long description similarity   (similar_text)
 * Score #4: LLM similarity                (optional, via ksf_FA_LLM ask_llm hook)
 *
 * Combined score is the weighted average of enabled scores. Pairs above a
 * threshold are proposed as parent<->child variation candidates and written to
 * 0_product_variation_suggestions for admin review (accept / reject / false
 * positive). This service never recreates products; it only records links.
 */
class VariationSimilarityService
{
    const WEIGHT_STOCK_ID = 0.40;
    const WEIGHT_SHORT_DESC = 0.30;
    const WEIGHT_LONG_DESC = 0.30;

    /** @var DbAdapterInterface */
    private $db;

    /** @var string */
    private $prefix;

    /** @var string Attribute separator used in stock_id suffixes ('-', '_', '.', etc.) */
    private $separator;

    public function __construct(DbAdapterInterface $db)
    {
        $this->db = $db;
        $this->prefix = $db->getTablePrefix();
        $this->separator = (string)(get_pref('ksf_pa_attr_separator') ?? '-');
    }

    /**
     * Get the attribute separator used when parsing stock_id suffixes.
     *
     * @return string Separator character (e.g. '-', '_', '.')
     */
    public function getAttrSeparator(): string
    {
        return $this->separator;
    }

    /**
     * Set the attribute separator used when parsing stock_id suffixes.
     *
     * @param string $separator Single non-alphanumeric separator character
     *                            (e.g. '-', '_', '.', '/', '\\', '|', ':', '+')
     * @return bool True on success, false when the separator is invalid
     */
    public function setAttrSeparator(string $separator): bool
    {
        $separator = mb_substr($separator, 0, 1, 'UTF-8');
        if ($separator === '' || $separator === ' ') {
            return false;
        }
        if (mb_ereg_match('^[[:alnum:]]$', $separator)) {
            return false;
        }
        if (preg_match('/[\x00-\x1f\x7f]/u', $separator)) {
            return false;
        }
        $this->separator = $separator;
        return set_pref('ksf_pa_attr_separator', $separator);
    }

    /**
     * All stock_ids belonging to one category (parent-child candidates must
     * share a category).
     *
     * @param int $categoryId
     * @return array<string>
     */
    public function stockIdsInCategory(int $categoryId): array
    {
        $p = $this->prefix;
        $rows = $this->db->query(
            "SELECT stock_id FROM {$p}stock_items WHERE category_id = :cat ORDER BY stock_id",
            ['cat' => $categoryId]
        );
        $out = [];
        foreach ($rows as $row) {
            $sid = (string)($row['stock_id'] ?? '');
            if ($sid !== '') {
                $out[] = $sid;
            }
        }
        return $out;
    }

    /**
     * Short + long description for a stock item.
     *
     * @param string $stockId
     * @return array{short: string, long: string}
     */
    public function descriptions(string $stockId): array
    {
        $p = $this->prefix;
        $row = $this->db->query(
            "SELECT description FROM {$p}stock_items WHERE stock_id = :sid LIMIT 1",
            ['sid' => $stockId]
        );
        $short = (string)($row[0]['description'] ?? '');
        $long = $short === '' ? '' : $short;
        return ['short' => $short, 'long' => $long];
    }

    /**
     * Similarity percentage (0-100) between two strings using similar_text.
     *
     * @param string $a
     * @param string $b
     * @return float 0-100
     */
    public function textSimilarity(string $a, string $b): float
    {
        if ($a === '' && $b === '') {
            return 100.0;
        }
        if ($a === '' || $b === '') {
            return 0.0;
        }
        similar_text($a, $b, $pct);
        return (float)round($pct, 2);
    }

    /**
     * Phonetic similarity via soundex (1.0 when codes match, 0.0 otherwise).
     *
     * @param string $a
     * @param string $b
     * @return float 0.0 or 1.0
     */
    public function soundexSimilarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }
        return soundex($a) === soundex($b) ? 1.0 : 0.0;
    }

    /**
     * Scores 1-3 for one product pair (no LLM).
     *
     * @param string $aStockId
     * @param string $bStockId
     * @param int $categoryId
     * @return array{stock_id: float, short_desc: float, long_desc: float, combined: float}
     */
    public function scorePair(string $aStockId, string $bStockId, int $categoryId): array
    {
        $aMeta = $this->descriptions($aStockId);
        $bMeta = $this->descriptions($bStockId);

        $stockIdScore = $this->textSimilarity($aStockId, $bStockId);
        if ($this->soundexSimilarity($aStockId, $bStockId) === 1.0) {
            $stockIdScore = max($stockIdScore, 90.0);
        }

        $shortScore = $this->textSimilarity($aMeta['short'], $bMeta['short']);
        $longScore = $this->textSimilarity($aMeta['long'], $bMeta['long']);

        $combined = round(
            ($stockIdScore * self::WEIGHT_STOCK_ID) +
            ($shortScore * self::WEIGHT_SHORT_DESC) +
            ($longScore * self::WEIGHT_LONG_DESC),
            2
        );

        return [
            'stock_id' => $stockIdScore,
            'short_desc' => $shortScore,
            'long_desc' => $longScore,
            'combined' => $combined,
        ];
    }

    /**
     * Whether LLM scoring (score #4) is enabled for this company.
     *
     * @return bool
     */
    public function isLlmScoringEnabled(): bool
    {
        return (string)(get_pref('ksf_pa_use_llm_scoring') ?? '') === '1';
    }

    /**
     * Enable / disable LLM scoring (score #4).
     *
     * @param bool $enabled
     * @return bool
     */
    public function setLlmScoringEnabled(bool $enabled): bool
    {
        return set_pref('ksf_pa_use_llm_scoring', $enabled ? '1' : '0');
    }

    /**
     * Score #4: ask the LLM (via ksf_FA_LLM ask_llm hook) whether two products
     * are variations of the same parent. Expects the LLM to reply with a
     * numeric 0-100 score; parses the first number found in the answer.
     *
     * @param string $aStockId
     * @param string $bStockId
     * @param array $aMeta
     * @param array $bMeta
     * @return float|null Score 0-100, or null when LLM unavailable/disabled.
     */
    public function llmScore(string $aStockId, string $bStockId, array $aMeta, array $bMeta): ?float
    {
        if (!$this->isLlmScoringEnabled()) {
            return null;
        }
        if (!function_exists('hook_invoke')) {
            return null;
        }

        $prompt = $this->buildLlmPrompt($aStockId, $bStockId, $aMeta, $bMeta);
        $data = ['prompt' => $prompt, 'context' => ['task' => 'variation_similarity']];
        $ok = hook_invoke('ksf_FA_LLM', 'ask_llm', $data, null);

        if ($ok !== true || !isset($data['answer'])) {
            return null;
        }

        $answer = (string)$data['answer'];
        if (preg_match('/(\d+(?:\.\d+)?)/', $answer, $m)) {
            return (float)min(100.0, max(0.0, (float)$m[1]));
        }
        return null;
    }

    /**
     * Full pair score including optional LLM score #4.
     *
     * @return array{stock_id: float, short_desc: float, long_desc: float, llm: float|null, combined: float}
     */
    public function scorePairFull(string $aStockId, string $bStockId, int $categoryId): array
    {
        $base = $this->scorePair($aStockId, $bStockId, $categoryId);
        $aMeta = $this->descriptions($aStockId);
        $bMeta = $this->descriptions($bStockId);
        $llm = $this->llmScore($aStockId, $bStockId, $aMeta, $bMeta);

        $parts = [
            'w' => $base['stock_id'] * self::WEIGHT_STOCK_ID,
            's' => $base['short_desc'] * self::WEIGHT_SHORT_DESC,
            'l' => $base['long_desc'] * self::WEIGHT_LONG_DESC,
        ];
        $weightSum = self::WEIGHT_STOCK_ID + self::WEIGHT_SHORT_DESC + self::WEIGHT_LONG_DESC;

        if ($llm !== null) {
            $parts['llm'] = $llm * 0.25;
            $weightSum += 0.25;
            $baseCombined = round(
                (($parts['w'] + $parts['s'] + $parts['l']) / ($weightSum - 0.25)) * 100,
                2
            );
            $combined = round(($baseCombined * ($weightSum - 0.25) + $llm * 0.25) / $weightSum, 2);
        } else {
            $combined = round(($parts['w'] + $parts['s'] + $parts['l']) / $weightSum, 2);
        }

        return [
            'stock_id' => $base['stock_id'],
            'short_desc' => $base['short_desc'],
            'long_desc' => $base['long_desc'],
            'llm' => $llm,
            'combined' => $combined,
        ];
    }

    /**
     * Infer a parent stock_id by stripping trailing variable indicators.
     *
     * Variable indicators are trailing dash-separated tokens that look like
     * size/color/etc. codes: purely numeric (44, 42), short alphabetic
     * (L, S, G, XL), or short alphanumeric (44G, G44). Stripping stops at the
     * first token that does not look like a variable indicator.
     *
     * Examples:
     *   belt-44    -> belt
     *   belt-42    -> belt
     *   prod-L-G   -> prod
     *   shirt      -> shirt  (no dashes, returns as-is)
     *   sashblue   -> sashblue  (no dash, no string matching)
     *
     * Languages that use compound words rather than hyphens (e.g. German)
     * will not have their stock_ids split; the full stock_id is returned.
     *
     * @param string $stockId FA stock_id
     * @return string Proposed parent stock_id, or the stock_id itself when no
     *                variable suffix can be stripped.
     */
    public function inferParentStockId(string $stockId): string
    {
        $parts = explode($this->separator, $stockId);
        if (count($parts) <= 1) {
            return $stockId;
        }

        $stem = $parts;
        while (count($stem) > 1) {
            $last = end($stem);
            if (!$this->isVariableIndicator($last)) {
                break;
            }
            array_pop($stem);
        }

        return implode($this->separator, $stem);
    }

    /**
     * Determine whether a dash-separated token looks like a variable
     * indicator (size, color, finish, etc.) rather than part of the base
     * product name.
     *
     * @param string $token
     * @return bool True when the token looks like a variable indicator.
     */
    private function isVariableIndicator(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        // Purely numeric: 44, 42, 100
        if (ctype_digit($token)) {
            return true;
        }

        // Short alphabetic: L, S, G, XL, M (1-3 letters)
        if (ctype_alpha($token) && strlen($token) <= 3) {
            return true;
        }

        // Short alphanumeric: 44G, G44, 42XL
        if (strlen($token) <= 5 && preg_match('/^[A-Za-z0-9]+$/', $token)
            && preg_match('/[0-9]/', $token) && preg_match('/[A-Za-z]/', $token)
        ) {
            return true;
        }

        return false;
    }

    /**
     * Group stock_ids in a category by inferred parent stock_id. Products
     * whose inferred parent matches are treated as potential siblings of the
     * same variable product family.
     *
     * @param int $categoryId
     * @return array<string, array<string>> parent_stock_id => list of child stock_ids
     */
    public function groupByInferredParent(int $categoryId): array
    {
        $ids = $this->stockIdsInCategory($categoryId);
        $groups = [];
        foreach ($ids as $id) {
            $parent = $this->inferParentStockId($id);
            $groups[$parent][] = $id;
        }
        return $groups;
    }

    /**
     * Score every pair within a category; return those at/above threshold.
     *
     * parent_stock_id is the inferred parent (via suffix stripping) of the
     * first stock_id in the pair, not merely the first item alphabetically.
     *
     * @param int $categoryId
     * @param float $threshold 0-100, combined score must be >= this
     * @return array<int, array{parent_stock_id: string, child_stock_id: string, stock_id: float, short_desc: float, long_desc: float, llm: float|null, combined: float}>
     */
    public function scoreCategory(int $categoryId, float $threshold = 70.0): array
    {
        $ids = $this->stockIdsInCategory($categoryId);
        $out = [];
        $n = 0;
        for ($i = 0; $i < count($ids); $i++) {
            for ($j = $i + 1; $j < count($ids); $j++) {
                $a = $ids[$i];
                $b = $ids[$j];
                $score = $this->scorePairFull($a, $b, $categoryId);
                if ($score['combined'] >= $threshold) {
                    $out[$n] = [
                        'parent_stock_id' => $this->inferParentStockId($a),
                        'child_stock_id' => $b,
                        'stock_id' => $score['stock_id'],
                        'short_desc' => $score['short_desc'],
                        'long_desc' => $score['long_desc'],
                        'llm' => $score['llm'],
                        'combined' => $score['combined'],
                    ];
                    $n++;
                }
            }
        }
        usort($out, function ($x, $y) {
            return $y['combined'] <=> $x['combined'];
        });
        return $out;
    }

    /**
     * Persist scored candidate pairs as pending suggestions (idempotent by
     * parent+child). Existing rows keep their status so prior reviews survive.
     *
     * @param int $categoryId
     * @param array $candidates
     * @return int number of new rows inserted
     */
    public function persistSuggestions(int $categoryId, array $candidates): int
    {
        $p = $this->prefix;
        $inserted = 0;
        foreach ($candidates as $c) {
            $exists = $this->db->query(
                "SELECT id FROM {$p}product_variation_suggestions
                 WHERE parent_stock_id = :p AND child_stock_id = :c LIMIT 1",
                ['p' => $c['parent_stock_id'], 'c' => $c['child_stock_id']]
            );
            if (!empty($exists)) {
                continue;
            }
            $this->db->query(
                "INSERT INTO {$p}product_variation_suggestions
                 (parent_stock_id, child_stock_id, category_id,
                  score_stock_id, score_short_desc, score_long_desc, score_llm, combined_score, status, created_ts)
                 VALUES (:p, :c, :cat, :s, :sh, :l, :llm, :comb, 'pending', NOW())",
                [
                    'p' => $c['parent_stock_id'],
                    'c' => $c['child_stock_id'],
                    'cat' => $categoryId,
                    's' => $c['stock_id'],
                    'sh' => $c['short_desc'],
                    'l' => $c['long_desc'],
                    'llm' => $c['llm'] === null ? null : $c['llm'],
                    'comb' => $c['combined'],
                ]
            );
            $inserted++;
        }
        return $inserted;
    }

    /**
     * Review a suggestion: accept / reject / false_positive.
     *
     * @param int $id
     * @param string $status 'accepted'|'rejected'|'false_positive'
     * @param string $reviewer user id / stock id of reviewer
     * @param string|null $notes
     * @return bool
     */
    public function reviewSuggestion(int $id, string $status, string $reviewer, ?string $notes = null): bool
    {
        if (!in_array($status, ['accepted', 'rejected', 'false_positive'], true)) {
            return false;
        }
        $p = $this->prefix;
        $this->db->query(
            "UPDATE {$p}product_variation_suggestions
             SET status = :st, reviewed_by = :rv, reviewed_ts = NOW(), notes = :nt
             WHERE id = :id",
            ['st' => $status, 'rv' => $reviewer, 'nt' => $notes ?? '', 'id' => $id]
        );
        return true;
    }

    /**
     * List pending suggestions for a category, ordered by combined score desc.
     *
     * @param int|null $categoryId
     * @param string|null $status filter
     * @return array
     */
    public function listSuggestions(?int $categoryId = null, ?string $status = null): array
    {
        $p = $this->prefix;
        $sql = "SELECT * FROM {$p}product_variation_suggestions WHERE 1=1";
        $params = [];
        if ($categoryId !== null) {
            $sql .= " AND category_id = :cat";
            $params['cat'] = $categoryId;
        }
        if ($status !== null) {
            $sql .= " AND status = :st";
            $params['st'] = $status;
        }
        $sql .= " ORDER BY combined_score DESC, created_ts DESC";
        return $this->db->query($sql, $params);
    }

    /**
     * Build the LLM prompt for similarity scoring.
     *
     * @return string
     */
    private function buildLlmPrompt(string $a, string $b, array $aMeta, array $bMeta): string
    {
        return
            "You are comparing two FrontAccounting stock items to decide whether they are variations (children) of the same parent product.\n"
            . "Item A (stock_id: $a): short=\"{$aMeta['short']}\" long=\"{$aMeta['long']}\"\n"
            . "Item B (stock_id: $b): short=\"{$bMeta['short']}\" long=\"{$bMeta['long']}\"\n"
            . "Consider shared product family, differing only in variable attributes (size, color, shape, finish, etc.).\n"
            . "Reply with ONLY a single integer 0-100: 100 = definitely variations of one parent, 0 = unrelated products.\n"
            . "Do not explain, do not add punctuation, just the integer.";
    }
}
