<?php

use App\Enums\ExpenseCategory;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Settings\Pages\ListSettings;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'panel_user', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

    $this->actingAs(User::factory()->create(['name' => 'Logged In Admin'])->assignRole('super_admin'));
});

it('matches table searches regardless of letter case', function (string $page, Closure $makeMatch, Closure $makeOther, string $search) {
    $match = $makeMatch();
    $other = $makeOther();

    foreach ([strtolower($search), strtoupper($search)] as $term) {
        Livewire::test($page)
            ->loadTable()
            ->searchTable($term)
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
    }
})->with([
    'customers' => [
        ListCustomers::class,
        fn (): Model => Customer::create(['name' => 'Abdulnasir Musa']),
        fn (): Model => Customer::create(['name' => 'Someone Else']),
        'Abdulnas',
    ],
    'products' => [
        ListProducts::class,
        fn (): Model => Product::create(['name' => 'Flex Banner', 'price' => 100]),
        fn (): Model => Product::create(['name' => 'Vinyl Sticker', 'price' => 100]),
        'Flex Ban',
    ],
    'expenses' => [
        ListExpenses::class,
        fn (): Model => Expense::create(['category' => ExpenseCategory::Utilities, 'date' => now(), 'description' => 'Diesel Purchase', 'amount' => 50]),
        fn (): Model => Expense::create(['category' => ExpenseCategory::Utilities, 'date' => now(), 'description' => 'Office Rent', 'amount' => 50]),
        'Diesel Pur',
    ],
    'invoices by customer name' => [
        ListInvoices::class,
        fn (): Model => Invoice::create(['customer_id' => Customer::create(['name' => 'Abdulnasir Musa'])->id, 'total' => 100, 'due' => 100]),
        fn (): Model => Invoice::create(['customer_id' => Customer::create(['name' => 'Someone Else'])->id, 'total' => 100, 'due' => 100]),
        'Abdulnas',
    ],
    'users' => [
        ListUsers::class,
        fn (): Model => User::factory()->create(['name' => 'Chidinma Okafor']),
        fn (): Model => User::factory()->create(['name' => 'Tunde Bello']),
        'Chidinma Ok',
    ],
    'settings' => [
        ListSettings::class,
        fn (): Model => Setting::factory()->create(['name' => 'Receipt_Footer_Text']),
        fn (): Model => Setting::factory()->create(['name' => 'Other_Setting']),
        'Receipt_Foot',
    ],
    'roles' => [
        ListRoles::class,
        fn (): Model => Role::create(['name' => 'Cashier', 'guard_name' => 'web']),
        fn (): Model => Role::create(['name' => 'Accountant', 'guard_name' => 'web']),
        'Cashi',
    ],
]);

it('matches filter dropdown searches regardless of letter case', function (string $page, string $filterName, Closure $makeMatch, string $search, string $label) {
    $match = $makeMatch();

    $select = Livewire::test($page)->instance()->getTableFiltersForm()->getComponentByStatePath("{$filterName}.value");

    expect($select->getSearchResults(strtolower($search)))->toBe([$match->getKey() => $label])
        ->and($select->getSearchResults(strtoupper($search)))->toBe([$match->getKey() => $label]);
})->with([
    'customers: customer name' => [ListCustomers::class, 'name', fn (): Model => Customer::create(['name' => 'Abdulnasir Musa']), 'Abdulnas', 'Abdulnasir Musa'],
    'invoices: customer' => [ListInvoices::class, 'customer_id', fn (): Model => Customer::create(['name' => 'Abdulnasir Musa']), 'Abdulnas', 'Abdulnasir Musa'],
    'products: created by' => [ListProducts::class, 'created_by', fn (): Model => User::factory()->create(['name' => 'Chidinma Okafor']), 'Chidinma Ok', 'Chidinma Okafor'],
]);
