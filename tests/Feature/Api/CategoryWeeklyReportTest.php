<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\TestCase;

#[RequiresPhpExtension('pdo_sqlite')]
class CategoryWeeklyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_weekly_report_splits_range_into_clipped_monday_to_sunday_weeks(): void
    {
        $token = $this->postJson('/api/auth/register', [
            'name' => 'Weekly Example',
            'email' => 'weekly@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->json('data.token');
        $auth = ['Authorization' => 'Bearer '.$token];

        $accountId = $this->withHeaders($auth)->postJson('/api/accounts', [
            'name' => 'Cash', 'type' => 'CASH', 'opening_balance' => '5000.00',
        ])->json('data.id');
        $foodId = collect($this->withHeaders($auth)->getJson('/api/categories')->json('data'))
            ->firstWhere('name', 'Food')['id'];

        foreach (['2026-12-02' => '100.00', '2026-12-06' => '50.00', '2026-12-07' => '25.00', '2026-12-31' => '10.00'] as $date => $amount) {
            $this->withHeaders($auth)->postJson('/api/transactions/expense', [
                'account_id' => $accountId,
                'category_id' => $foodId,
                'amount' => $amount,
                'transaction_date' => $date,
            ])->assertCreated();
        }

        // 2026-12-01 is a Tuesday: week 1 is Tue 1 - Sun 6, week 5 is Mon 28 - Thu 31.
        $response = $this->withHeaders($auth)->getJson('/api/reports/category-weekly-analysis?'.http_build_query([
            'from_date' => '2026-12-01',
            'to_date' => '2026-12-31',
            'category_ids' => [$foodId],
        ]))->assertOk();

        $weeks = $response->json('data.weeks');
        $this->assertCount(5, $weeks);
        $this->assertSame(['2026-12-01', '2026-12-06'], [$weeks[0]['week_start'], $weeks[0]['week_end']]);
        $this->assertSame(['2026-12-07', '2026-12-13'], [$weeks[1]['week_start'], $weeks[1]['week_end']]);
        $this->assertSame(['2026-12-28', '2026-12-31'], [$weeks[4]['week_start'], $weeks[4]['week_end']]);
        $this->assertSame('150.00', $weeks[0]['total_amount']);
        $this->assertSame('25.00', $weeks[1]['total_amount']);
        $this->assertSame('10.00', $weeks[4]['total_amount']);
        $this->assertSame('185.00', $response->json('data.summary.total_amount'));
    }

    public function test_category_weekly_report_requires_owned_categories(): void
    {
        $token = $this->postJson('/api/auth/register', [
            'name' => 'Weekly Example',
            'email' => 'weekly2@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/reports/category-weekly-analysis?from_date=2026-12-01&to_date=2026-12-31')
            ->assertStatus(422);
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/reports/category-weekly-analysis?category_ids[]=999999')
            ->assertStatus(422);
    }
}
