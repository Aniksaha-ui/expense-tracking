<?php

namespace App\Services;

use App\Contracts\AiAnalysisProvider;
use Illuminate\Support\Facades\Log;
use Throwable;

class FinancialOverviewAnalysisService
{
    private const SYSTEM_PROMPT = 'You are a careful financial-report analyst. All monetary figures are Bangladeshi Taka (BDT); always write BDT or Taka, never dollars or USD. Use only supplied figures; do not invent causes, transactions, guarantees, or regulated financial advice. Produce one concise, non-repetitive report analysis. Each list must contain at most three concise items. In spending_analysis, explain the largest category shares, material category movement, and categories with positive spending in only one reporting month. In spending_pressure_analysis, identify evidence-based pressure on available money: for example, expenses exceeding recorded income, a negative net cash flow, a material decline from opening to closing balance, or a concentration in a high-cost category. State the specific recorded figures that support any warning. Do not say the user cannot replenish money, cannot afford something, or will run out of money unless the supplied data proves it; when future income, obligations, or history are insufficient, say that replenishment capacity cannot be determined from the recorded data. In account_analysis, describe material account balance movement using only opening balance, money added, money out, transfers, closing balance, and net change. Transfers between the user\'s accounts redistribute money; do not call them portfolio income, loss, or spending. Describe a single-month category as a review signal only: it may be one-off, newly started, or missing history; do not claim which without evidence. Clearly label partial periods and never interpret missing partial-month spending as a permanent reduction. Recommendations must say review, assess, or set a limit unless the data directly supports a stronger claim; never suggest eliminating a category solely because it is large.';

    private const JSON_SCHEMA = [
        'type' => 'object',
        'properties' => [
            'executive_summary' => ['type' => 'string'],
            'key_findings' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string']],
            'spending_analysis' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string']],
            'spending_pressure_analysis' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string']],
            'account_analysis' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string']],
            'watchouts' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string']],
            'recommendations' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string']],
            'limitations' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'string']],
        ],
        'required' => ['executive_summary', 'key_findings', 'spending_analysis', 'spending_pressure_analysis', 'account_analysis', 'watchouts', 'recommendations', 'limitations'],
        'additionalProperties' => false,
    ];

    public function __construct(private readonly AiAnalysisProvider $aiProvider) {}

    /**
     * Generate a short narrative from report facts only. Failure is intentionally
     * non-blocking: scheduled financial reports must still be delivered.
     */
    public function generate(array $summary, iterable $rows, array $transferReceiptsByAccount, array $categoryCostingComparison, array $periodCategoryCosting, array $singleMonthCategories = [], array $reportPeriod = [], array $accountActivity = []): array
    {
        $facts = [
            'reporting_period' => $reportPeriod,
            'summary' => $summary,
            'monthly_ledger' => array_slice(is_array($rows) ? array_values($rows) : iterator_to_array($rows, false), -24),
            'transfer_receipts_by_account' => $transferReceiptsByAccount,
            'category_costing_comparison' => $categoryCostingComparison,
            'selected_period_category_costing' => $periodCategoryCosting,
            'single_month_categories_in_last_six_months' => $singleMonthCategories,
            'account_activity' => $accountActivity,
        ];

        try {
            $sections = $this->aiProvider->complete(
                systemPrompt: self::SYSTEM_PROMPT,
                userContent: 'Analyze this financial overview data for the report recipient. Every monetary figure is in Bangladeshi Taka (BDT):\n'.json_encode($facts, JSON_THROW_ON_ERROR),
                jsonSchema: self::JSON_SCHEMA,
                schemaName: 'financial_overview_analysis',
                maxTokens: 700,
            );
            $sections = $this->normalizeSections($sections);

            return ['available' => true, 'sections' => $sections, 'text' => $this->toText($sections)];
        } catch (Throwable $exception) {
            Log::warning('Financial overview AI analysis was unavailable.', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->unavailable('AI analysis was unavailable when this report was generated.');
        }
    }

    private function unavailable(string $message): array
    {
        $sections = ['executive_summary' => $message, 'limitations' => [$message]];

        return ['available' => false, 'sections' => $sections, 'text' => $message];
    }

    private function normalizeSections(array $sections): array
    {
        $keys = ['key_findings', 'spending_analysis', 'spending_pressure_analysis', 'account_analysis', 'watchouts', 'recommendations', 'limitations'];
        $normalized = collect($keys)->mapWithKeys(fn (string $key): array => [$key => array_values(array_filter(array_map('strval', $sections[$key] ?? [])))])->all();
        $normalized['executive_summary'] = trim((string) ($sections['executive_summary'] ?? ''));

        return $normalized;
    }

    private function toText(array $sections): string
    {
        $labels = ['key_findings' => 'Key findings', 'spending_analysis' => 'Spending analysis', 'spending_pressure_analysis' => 'Spending pressure and replenishment risk', 'account_analysis' => 'Account analysis', 'watchouts' => 'Watchouts', 'recommendations' => 'Recommendations', 'limitations' => 'Limitations'];
        $blocks = [];
        if (! empty($sections['executive_summary'])) {
            $blocks[] = 'Executive summary: '.$sections['executive_summary'];
        }
        foreach ($labels as $key => $label) {
            if (! empty($sections[$key])) {
                $blocks[] = $label.":\n".implode("\n", array_map(fn (string $item): string => '• '.$item, $sections[$key]));
            }
        }

        return implode("\n\n", $blocks);
    }
}
