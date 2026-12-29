<?php

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'panel_user', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

    $this->actingAs(User::factory()->create()->assignRole('super_admin'));
});

/**
 * @param  array<int, float|int>  $dueAmounts
 */
function createCustomerWithInvoices(string $name, array $dueAmounts): Customer
{
    $customer = Customer::create(['name' => $name]);

    foreach ($dueAmounts as $due) {
        Invoice::create([
            'customer_id' => $customer->id,
            'total' => 1000,
            'paid' => 1000 - $due,
            'due' => $due,
            'status' => $due > 0 ? 'unpaid' : 'paid',
        ]);
    }

    return $customer;
}

it('shows only customers with an outstanding balance on any invoice', function () {
    $owing = createCustomerWithInvoices('Owing Customer', [500]);
    $mixed = createCustomerWithInvoices('Mixed Customer', [0, 250]);
    $paidUp = createCustomerWithInvoices('Paid Customer', [0, 0]);
    $noInvoices = createCustomerWithInvoices('New Customer', []);

    Livewire::test(ListCustomers::class)
        ->loadTable()
        ->filterTable('has_outstanding')
        ->assertCanSeeTableRecords([$owing, $mixed])
        ->assertCanNotSeeTableRecords([$paidUp, $noInvoices]);
});

it('shows every customer when the outstanding filter is off', function () {
    $customers = [
        createCustomerWithInvoices('Owing Customer', [500]),
        createCustomerWithInvoices('Paid Customer', [0]),
        createCustomerWithInvoices('New Customer', []),
    ];

    Livewire::test(ListCustomers::class)
        ->loadTable()
        ->filterTable('has_outstanding', false)
        ->assertCanSeeTableRecords($customers);
});

it('scopes customers to those with outstanding invoices', function () {
    $owing = createCustomerWithInvoices('Owing Customer', [500]);
    createCustomerWithInvoices('Paid Customer', [0]);
    createCustomerWithInvoices('New Customer', []);

    expect(Customer::query()->withOutstandingInvoices()->pluck('id')->all())
        ->toBe([$owing->id]);
});

it('does not offer a created by filter', function () {
    $table = Livewire::test(ListCustomers::class)->instance()->getTable();

    expect($table->getFilter('has_outstanding'))->not->toBeNull()
        ->and($table->getFilter('created_by'))->toBeNull();
});

it('finds customers in the name filter regardless of letter case', function () {
    $match = Customer::create(['name' => 'Abdulnasir Musa']);
    Customer::create(['name' => 'Someone Else']);

    $filter = Livewire::test(ListCustomers::class)->instance()->getTable()->getFilter('name');
    $select = $filter->getSchemaComponents()[0];

    expect($select->getSearchResults('abdulnas'))->toBe([$match->id => 'Abdulnasir Musa'])
        ->and($select->getSearchResults('ABDULNAS'))->toBe([$match->id => 'Abdulnasir Musa']);
});
