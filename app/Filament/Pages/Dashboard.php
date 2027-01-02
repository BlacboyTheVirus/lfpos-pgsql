<?php

namespace App\Filament\Pages;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Setting;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected ?string $heading = null;

    // Shared currency settings cache for widgets
    protected static ?array $currencySettingsCache = null;

    /**
     * Get cached currency settings to share across all widgets.
     * This prevents each widget from querying the cache table independently.
     */
    public static function getCachedCurrencySettings(): array
    {
        if (static::$currencySettingsCache === null) {
            static::$currencySettingsCache = Setting::getCurrencySettings();
        }

        return static::$currencySettingsCache;
    }

    /**
     * Format money using cached currency settings.
     * Widgets should use this method instead of Setting::formatMoney()
     * to avoid repeated cache queries.
     */
    public static function formatMoney(int $amount): string
    {
        $settings = static::getCachedCurrencySettings();

        $formatted = number_format(
            $amount,
            $settings['decimal_places'],
            $settings['decimal_separator'],
            $settings['thousands_separator']
        );

        return $settings['currency_position'] === 'before'
            ? $settings['currency_symbol'].' '.$formatted
            : $formatted.' '.$settings['currency_symbol'];
    }

    public function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\DashboardStatsWidget::class,
            \App\Filament\Widgets\InvoiceTotalsChart::class,
            \App\Filament\Widgets\ProductRevenueChart::class,
            \App\Filament\Widgets\TopCustomersWidget::class,
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // Date Range Toggle Buttons - Full Screen Width
                ToggleButtons::make('date_range')
                    ->label(fn ($get) => 'Date Range | '.$this->getHumanReadableDateRange($get))
                    ->options([
                        'today' => 'Today',
                        'last_week' => 'Last 7 Days',
                        'this_week' => 'This Week',
                        'last_month' => 'Last 30 Days',
                        'this_month' => 'This Month',
                        'last_year' => 'Last Year',
                        'this_year' => 'This Year',
                        'year' => 'Year',
                        'all' => 'All',
                        'custom' => 'Custom',
                    ])
                    ->default('all')
                    ->inline()
                    ->live()
                    ->columnSpanFull()
                    ->afterStateUpdated(function ($state, $get, $set): void {
                        if ($state === 'year' && blank($get('year'))) {
                            $set('year', now()->year);
                        }
                    }),

                Grid::make(3)
                    ->schema([
                        Select::make('year')
                            ->label('Year')
                            ->inlineLabel()
                            ->options(fn (): array => static::getAvailableYears())
                            ->default(now()->year)
                            ->selectablePlaceholder(false)
                            ->live(),
                    ])
                    ->visible(fn ($get) => $get('date_range') === 'year')
                    ->columnSpan(['lg' => 3]),

                // Custom Date Pickers - Full Width, 2-column layout
                Grid::make(3)
                    ->schema([
                        DatePicker::make('date_from')
                            ->label('From')
                            ->inlineLabel()
                            ->visible(fn ($get) => $get('date_range') === 'custom')
                            ->maxDate(today())
                            ->live(),

                        DatePicker::make('date_to')
                            ->label('To')
                            ->inlineLabel()
                            ->visible(fn ($get) => $get('date_range') === 'custom')
                            ->maxDate(today())
                            ->live(),
                    ])
                    ->visible(fn ($get) => $get('date_range') === 'custom')
                    ->columnSpan(['lg' => 3]),
            ]);
    }

    protected function getHumanReadableDateRange($get): string
    {
        $dateRange = $get('date_range') ?? 'all';

        switch ($dateRange) {
            case 'today':
                return Carbon::today()->format('d M Y');

            case 'last_week':
                return Carbon::now()->subWeek()->format('d M').' - '.Carbon::yesterday()->format('d M Y');

            case 'this_week':
                return Carbon::now()->startOfWeek(Carbon::SUNDAY)->format('d M').' - '.Carbon::now()->endOfWeek(Carbon::SATURDAY)->format('d M Y');

            case 'last_month':
                return Carbon::now()->subMonth()->format('d M').' - '.Carbon::yesterday()->format('d M Y');

            case 'this_month':
                return Carbon::now()->format('M Y');

            case 'last_year':
                return Carbon::now()->subYear()->format('Y');

            case 'this_year':
                return Carbon::now()->format('Y');

            case 'year':
                return (string) ($get('year') ?: Carbon::now()->year);

            case 'custom':
                $dateFrom = $get('date_from');
                $dateTo = $get('date_to');

                if ($dateFrom && $dateTo) {
                    return Carbon::parse($dateFrom)->format('d M').' - '.Carbon::parse($dateTo)->format('d M Y');
                } elseif ($dateFrom) {
                    return 'From '.Carbon::parse($dateFrom)->format('d M Y');
                } elseif ($dateTo) {
                    return 'Until '.Carbon::parse($dateTo)->format('d M Y');
                }

                return 'Custom Range';

            case 'all':
            default:
                return 'All Time';
        }
    }

    /**
     * Years that have invoices or expenses, newest first, always including the current year.
     *
     * @return array<int, string>
     */
    public static function getAvailableYears(): array
    {
        $currentYear = now()->year;

        $earliestDates = array_filter([
            Invoice::query()->min('date'),
            Expense::query()->min('date'),
        ]);

        $earliestYear = $earliestDates === []
            ? $currentYear
            : min(array_map(fn (mixed $date): int => Carbon::parse((string) $date)->year, $earliestDates));

        $years = range($currentYear, min($earliestYear, $currentYear));

        return array_combine($years, array_map('strval', $years));
    }

    public function getColumns(): array|int
    {
        return [
            'default' => 1,
            'sm' => 2,
            'md' => 4,
            'lg' => 4,
            'xl' => 4,
            '2xl' => 4,
        ];
    }
}
