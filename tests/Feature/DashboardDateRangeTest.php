<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\DashboardStatsWidget;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2027-01-02 10:00:00');

    Role::firstOrCreate(['name' => 'panel_user', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

    $this->actingAs(User::factory()->create()->assignRole('super_admin'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function createInvoiceOn(string $date, float|int $total): Invoice
{
    return Invoice::create([
        'customer_id' => Customer::firstOrCreate(['name' => 'Dashboard Customer'])->id,
        'date' => $date,
        'total' => $total,
        'paid' => $total,
        'due' => 0,
        'status' => 'paid',
    ]);
}

it('keeps the custom dates when another date range is picked', function () {
    Livewire::test(Dashboard::class)
        ->set('filters.date_range', 'custom')
        ->set('filters.date_from', '2026-01-01')
        ->set('filters.date_to', '2026-06-30')
        ->set('filters.date_range', 'last_year')
        ->assertSet('filters.date_from', '2026-01-01')
        ->assertSet('filters.date_to', '2026-06-30')
        ->set('filters.date_range', 'custom')
        ->assertSet('filters.date_from', '2026-01-01')
        ->assertSet('filters.date_to', '2026-06-30');
});

it('offers a year option that defaults to the current year', function () {
    Livewire::test(Dashboard::class)
        ->set('filters.date_range', 'year')
        ->assertSet('filters.year', 2027);
});

it('lists every year from the earliest invoice to the current year, newest first', function () {
    createInvoiceOn('2025-03-10', 100);

    expect(Dashboard::getAvailableYears())->toBe([2027 => '2027', 2026 => '2026', 2025 => '2025']);
});

it('lists only the current year when there is no data', function () {
    expect(Dashboard::getAvailableYears())->toBe([2027 => '2027']);
});

it('limits the stats to the chosen year and compares them with the year before', function () {
    createInvoiceOn('2024-12-31', 999);
    createInvoiceOn('2025-05-01', 200);
    createInvoiceOn('2026-01-01', 300);
    createInvoiceOn('2026-12-31', 400);
    createInvoiceOn('2027-01-01', 999);

    $stats = Livewire::test(DashboardStatsWidget::class, [
        'pageFilters' => ['date_range' => 'year', 'year' => 2026],
    ])->instance()->cachedStatsData();

    expect($stats['currentTotalInvoices'])->toEqual(700)
        ->and($stats['currentInvoiceCount'])->toEqual(2)
        ->and($stats['previousTotalInvoices'])->toEqual(200)
        ->and($stats['previousInvoiceCount'])->toEqual(1);
});

it('uses the current year when the year option has no year stored', function () {
    createInvoiceOn('2026-06-01', 300);
    createInvoiceOn('2027-01-01', 150);

    $stats = Livewire::test(DashboardStatsWidget::class, [
        'pageFilters' => ['date_range' => 'year'],
    ])->instance()->cachedStatsData();

    expect($stats['currentTotalInvoices'])->toEqual(150)
        ->and($stats['previousTotalInvoices'])->toEqual(300);
});
