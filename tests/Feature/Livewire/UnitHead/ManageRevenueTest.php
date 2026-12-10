<?php

use App\Livewire\UnitHead\ManageRevenue;
use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\CategoryPriceHistory;
use App\Models\TransactionCategory;
use App\Notifications\CategoryPriceUpdated;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();

    $this->unit = BusinessUnit::where('code', 'SC')->firstOrFail();
    $this->unitHead = createUserWithRole('kepala_unit', $this->unit);
    $this->treasurer = createUserWithRole('bendahara');
    $this->director = createUserWithRole('direktur_bumdes');
});

test('unit heads can update a category price', function () {
    $category = TransactionCategory::factory()->for($this->unit)->create([
        'account_id' => Account::where('code', '4-2000')->value('id'),
        'name' => 'Tiket SC',
    ]);
    CategoryPriceHistory::factory()->for($category)->create([
        'price' => 10_000,
        'effective_from' => '2026-01-01',
    ]);

    $this->actingAs($this->unitHead);

    Livewire::test(ManageRevenue::class)
        ->set("prices.{$category->id}", '15.000')
        ->call('updatePrice', $category->id)
        ->assertHasNoErrors()
        ->assertDispatched('swal-alert', icon: 'success');

    expect($category->priceAt(now()))->toBe(15_000.0);
});

test('price updates notify the financial roles', function () {
    Notification::fake();

    $category = TransactionCategory::factory()->for($this->unit)->create([
        'account_id' => Account::where('code', '4-2000')->value('id'),
        'name' => 'Tiket SC',
    ]);
    CategoryPriceHistory::factory()->for($category)->create([
        'price' => 10_000,
        'effective_from' => '2026-01-01',
    ]);

    $this->actingAs($this->unitHead);

    Livewire::test(ManageRevenue::class)
        ->set("prices.{$category->id}", '15.000')
        ->call('updatePrice', $category->id);

    Notification::assertSentTo(
        [$this->treasurer, $this->director],
        CategoryPriceUpdated::class,
    );
});

test('the create modal renders a bounded account listbox and accepts its string value', function () {
    $this->actingAs($this->unitHead);

    $account = Account::where('code', '4-2000')->firstOrFail();

    Livewire::test(ManageRevenue::class)
        ->set('showCreateForm', true)
        ->assertSee('Tambah Kategori Pendapatan')
        ->assertSeeHtml('role="listbox"')
        ->set('categoryName', 'Tiket Uji')
        ->set('categoryType', 'harga_x_qty')
        ->set('categoryPrice', '5.000')
        ->set('categoryAccountId', (string) $account->id)
        ->call('createCategory')
        ->assertHasNoErrors()
        ->assertSet('showCreateForm', false);

    expect(TransactionCategory::where('name', 'Tiket Uji')->value('account_id'))->toBe($account->id);
});
