<?php

use App\Models\ExpenseType;
use App\Models\Expense;
use App\Models\IncomeType;
use App\Models\BudgetCategory;
use App\Models\User;
use App\Models\AcademicYear;
use App\Models\SchoolAccount;
use App\Models\VirtualWallet;
use App\Services\ExpensePostingService;
use App\Services\GrantIncomeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function financeMasterStatusFixture($test): array
{
    $schoolId = DB::table('schools')->insertGetId([
        'name' => 'Sekolah Status Master',
        'level' => 'sma',
        'ownership' => 'swasta',
        'status' => 'active',
        'is_active' => true,
    ]);
    $user = User::factory()->create(['role' => 'bendahara']);
    DB::table('school_user_roles')->insert([
        'school_id' => $schoolId,
        'user_id' => $user->id,
        'role' => 'bendahara',
        'is_active' => true,
        'membership_status' => 'active',
    ]);
    $test->actingAs($user)->withSession(['active_school_id' => $schoolId]);

    return [$schoolId, $user];
}

it('creates finance master types as active by default', function () {
    [$schoolId] = financeMasterStatusFixture($this);

    $incomeType = IncomeType::create([
        'school_id' => $schoolId,
        'code' => 'JP0001',
        'name' => 'SPP',
        'category' => 'Komite',
    ]);
    $expenseType = ExpenseType::create([
        'school_id' => $schoolId,
        'code' => 'JPK-0001',
        'name' => 'ATK',
        'source_funding' => 'Komite',
    ]);

    expect($incomeType->fresh()->is_active)->toBeTrue()
        ->and($expenseType->fresh()->is_active)->toBeTrue();
});

it('deactivates and reactivates finance master types without deleting them', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    $incomeType = IncomeType::create(['school_id' => $schoolId, 'code' => 'JP0001', 'name' => 'SPP', 'category' => 'Komite']);
    $expenseType = ExpenseType::create(['school_id' => $schoolId, 'code' => 'JPK-0001', 'name' => 'ATK', 'source_funding' => 'Komite']);

    $this->patch("/finance/income-types/{$incomeType->id}/status", ['is_active' => false])->assertRedirect();
    $this->patch("/finance/expense-types/{$expenseType->id}/status", ['is_active' => false])->assertRedirect();
    expect($incomeType->fresh()->is_active)->toBeFalse()
        ->and($expenseType->fresh()->is_active)->toBeFalse();

    $this->patch("/finance/income-types/{$incomeType->id}/status", ['is_active' => true])->assertRedirect();
    $this->patch("/finance/expense-types/{$expenseType->id}/status", ['is_active' => true])->assertRedirect();
    expect($incomeType->fresh()->is_active)->toBeTrue()
        ->and($expenseType->fresh()->is_active)->toBeTrue();
    expect(IncomeType::count())->toBe(1)->and(ExpenseType::count())->toBe(1);
});

it('does not expose permanent delete endpoints for finance master types', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    $incomeType = IncomeType::create(['school_id' => $schoolId, 'code' => 'JP0001', 'name' => 'SPP', 'category' => 'Komite']);
    $expenseType = ExpenseType::create(['school_id' => $schoolId, 'code' => 'JPK-0001', 'name' => 'ATK', 'source_funding' => 'Komite']);

    $this->delete("/finance/income-types/{$incomeType->id}")->assertMethodNotAllowed();
    $this->delete("/finance/expense-types/{$expenseType->id}")->assertMethodNotAllowed();
    expect($incomeType->fresh())->not->toBeNull()->and($expenseType->fresh())->not->toBeNull();
});

it('rejects status changes for a finance master from another school', function () {
    financeMasterStatusFixture($this);
    $otherSchoolId = DB::table('schools')->insertGetId([
        'name' => 'Sekolah Lain', 'level' => 'sma', 'ownership' => 'swasta', 'status' => 'active', 'is_active' => true,
    ]);
    $incomeType = IncomeType::create(['school_id' => $otherSchoolId, 'code' => 'JP0001', 'name' => 'SPP Lain', 'category' => 'Komite']);
    $expenseType = ExpenseType::create(['school_id' => $otherSchoolId, 'code' => 'JPK-0001', 'name' => 'ATK Lain', 'source_funding' => 'Komite']);

    $this->patch("/finance/income-types/{$incomeType->id}/status", ['is_active' => false])->assertForbidden();
    $this->patch("/finance/expense-types/{$expenseType->id}/status", ['is_active' => false])->assertForbidden();
    expect($incomeType->fresh()->is_active)->toBeTrue()->and($expenseType->fresh()->is_active)->toBeTrue();
});

it('offers only supported sources and groups active BOS components by source', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    BudgetCategory::create(['school_id' => $schoolId, 'code' => 'REG-01', 'name' => 'Buku', 'source_funding' => 'BOS Reguler', 'is_active' => true]);
    BudgetCategory::create(['school_id' => $schoolId, 'code' => 'AFR-01', 'name' => 'Akses Daerah', 'source_funding' => 'BOS Afirmasi', 'is_active' => true]);
    BudgetCategory::create(['school_id' => $schoolId, 'code' => 'KIN-01', 'name' => 'Prestasi', 'source_funding' => 'BOS Kinerja', 'is_active' => true]);
    BudgetCategory::create(['school_id' => $schoolId, 'code' => 'OLD-01', 'name' => 'Komponen Lama', 'source_funding' => 'BOS Reguler', 'is_active' => false]);

    $this->get('/finance/expense-types')->assertOk()
        ->assertViewHas('sourceFundings', ['Komite', 'BOS Reguler', 'BOS Afirmasi', 'BOS Kinerja'])
        ->assertViewHas('bosComponentsBySource', [
            'BOS Reguler' => ['Buku'],
            'BOS Afirmasi' => ['Akses Daerah'],
            'BOS Kinerja' => ['Prestasi'],
        ]);
});

it('uses independent BOS and non BOS expense code sequences', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    foreach ([
        ['BOS Reguler', 'Buku'],
        ['BOS Kinerja', 'Prestasi'],
    ] as [$source, $component]) {
        BudgetCategory::create(['school_id' => $schoolId, 'code' => str($source)->slug(), 'name' => $component, 'source_funding' => $source, 'is_active' => true]);
        $this->post('/finance/expense-types', ['name' => "Belanja {$component}", 'source_funding' => $source, 'bos_component' => $component])->assertSessionHasNoErrors();
    }
    $this->post('/finance/expense-types', ['name' => 'Rapat Komite', 'source_funding' => 'Komite'])->assertSessionHasNoErrors();

    expect(ExpenseType::where('name', 'Belanja Buku')->value('code'))->toBe('BOS-0001')
        ->and(ExpenseType::where('name', 'Belanja Prestasi')->value('code'))->toBe('BOS-0002')
        ->and(ExpenseType::where('name', 'Rapat Komite')->value('code'))->toBe('JPK-0001');
});

it('rejects unsupported sources and mismatched or inactive BOS components', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    BudgetCategory::create(['school_id' => $schoolId, 'code' => 'REG-01', 'name' => 'Buku', 'source_funding' => 'BOS Reguler', 'is_active' => true]);
    BudgetCategory::create(['school_id' => $schoolId, 'code' => 'KIN-01', 'name' => 'Komponen Lama', 'source_funding' => 'BOS Kinerja', 'is_active' => false]);

    $this->post('/finance/expense-types', ['name' => 'BOP Lama', 'source_funding' => 'BOP', 'bos_component' => 'Buku'])->assertSessionHasErrors('source_funding');
    $this->post('/finance/expense-types', ['name' => 'Salah Pasangan', 'source_funding' => 'BOS Kinerja', 'bos_component' => 'Buku'])->assertSessionHasErrors('bos_component');
    $this->post('/finance/expense-types', ['name' => 'Tidak Aktif', 'source_funding' => 'BOS Kinerja', 'bos_component' => 'Komponen Lama'])->assertSessionHasErrors('bos_component');
    expect(ExpenseType::count())->toBe(0);
});

it('renders reversible status actions without delete controls on both master pages', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    IncomeType::create(['school_id' => $schoolId, 'code' => 'JP0001', 'name' => 'SPP Aktif', 'category' => 'Komite', 'is_active' => true]);
    IncomeType::create(['school_id' => $schoolId, 'code' => 'JP0002', 'name' => 'SPP Lama', 'category' => 'Komite', 'is_active' => false]);
    ExpenseType::create(['school_id' => $schoolId, 'code' => 'JPK-0001', 'name' => 'ATK Aktif', 'source_funding' => 'Komite', 'is_active' => true]);
    ExpenseType::create(['school_id' => $schoolId, 'code' => 'JPK-0002', 'name' => 'ATK Lama', 'source_funding' => 'Komite', 'is_active' => false]);

    foreach (['/finance/income-types', '/finance/expense-types'] as $url) {
        $this->get($url)->assertOk()
            ->assertSee('Aktif')
            ->assertSee('Nonaktif')
            ->assertSee('Nonaktifkan')
            ->assertSee('Aktifkan');
    }
});

it('excludes inactive income types from operational selectors', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    $active = IncomeType::create(['school_id' => $schoolId, 'code' => 'HIB-01', 'name' => 'Hibah Aktif', 'category' => 'Hibah', 'is_active' => true]);
    IncomeType::create(['school_id' => $schoolId, 'code' => 'HIB-02', 'name' => 'Hibah Lama', 'category' => 'Hibah', 'is_active' => false]);

    expect(app(GrantIncomeService::class)->types($schoolId)->pluck('id')->all())->toBe([$active->id]);
    $this->get('/finance/billing')->assertOk()
        ->assertViewHas('incomeTypes', fn ($types) => $types->pluck('id')->all() === [$active->id]);
});

it('excludes and rejects inactive expense types for new expenses', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    AcademicYear::create(['school_id' => $schoolId, 'year' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true]);
    $active = ExpenseType::create(['school_id' => $schoolId, 'code' => 'JPK-0001', 'name' => 'ATK Aktif', 'source_funding' => 'Komite', 'is_active' => true]);
    $inactive = ExpenseType::create(['school_id' => $schoolId, 'code' => 'JPK-0002', 'name' => 'ATK Lama', 'source_funding' => 'Komite', 'is_active' => false]);
    $account = SchoolAccount::create(['school_id' => $schoolId, 'name' => 'Kas Komite', 'type' => 'Tunai', 'source_funding' => 'komite', 'is_active' => true, 'current_balance' => 500000]);
    $wallet = VirtualWallet::create(['school_id' => $schoolId, 'name' => 'Dompet Komite', 'source' => 'komite', 'status' => 'active', 'nominal' => 500000]);

    $this->get('/bos/belanja?tab=komite')->assertOk()
        ->assertViewHas('komiteExpenseTypes', fn ($types) => $types->pluck('id')->all() === [$active->id]);

    expect(fn () => app(ExpensePostingService::class)->sources($schoolId, [
        'source_funding' => 'Komite', 'payment_method' => 'Tunai', 'amount' => 1000,
        'account_id' => $account->id, 'virtual_wallet_id' => $wallet->id, 'expense_type_id' => $inactive->id,
    ]))->toThrow(ValidationException::class);
});

it('renders committee reports without querying a missing expense category column', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    $type = ExpenseType::create(['school_id' => $schoolId, 'code' => 'JPK-0001', 'name' => 'ATK Komite', 'source_funding' => 'Komite']);
    $year = AcademicYear::create(['school_id' => $schoolId, 'year' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true]);
    Expense::create([
        'school_id' => $schoolId,
        'academic_year_id' => $year->id,
        'expense_type_id' => $type->id,
        'expense_name' => 'Belanja ATK',
        'amount' => 25000,
        'transaction_date' => '2026-11-30',
        'source_funding' => 'Komite',
        'payment_method' => 'Tunai',
        'status' => 'approved',
    ]);

    $this->get('/finance/reports?tab=komite')->assertOk()->assertSee('Belanja ATK');
});

it('does not recreate default expense types after the last active type is deactivated', function () {
    [$schoolId] = financeMasterStatusFixture($this);
    AcademicYear::create(['school_id' => $schoolId, 'year' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true]);
    ExpenseType::create(['school_id' => $schoolId, 'code' => 'JPK-0001', 'name' => 'Komite Lama', 'source_funding' => 'Komite', 'is_active' => false]);

    $this->get('/bos/belanja?tab=komite')->assertOk()
        ->assertViewHas('komiteExpenseTypes', fn ($types) => $types->isEmpty());
    expect(ExpenseType::count())->toBe(1);
});
