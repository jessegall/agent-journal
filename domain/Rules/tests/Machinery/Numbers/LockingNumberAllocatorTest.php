<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Machinery\Numbers;

use App\Access\Exceptions\StackLockTimedOut;
use App\Bus\Contracts\CommandBus;
use App\Bus\OutsideCommandAllowance;
use App\Records\Exceptions\NumberLimitReached;
use App\Records\Models\GlobalGroup;
use App\Records\Models\NumberGroup;
use App\Records\Numbers\LockingNumberAllocator;
use App\Support\Eloquent\Exceptions\NumberChanged;
use App\Support\StackOperationDeadline;
use Domain\Rules\RulesDomain;
use Domain\Rules\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\Modules\Ledger\Commands\OpenLedger\OpenLedgerCommand;
use Tests\Fixtures\Modules\Ledger\Commands\WriteEntry\WriteEntryCommand;
use Tests\Fixtures\Modules\Ledger\Exceptions\EntryRefused;
use Tests\Fixtures\Modules\Ledger\LedgerDomain;
use Tests\Fixtures\Modules\Ledger\Models\Ledger;
use Tests\Fixtures\Modules\Ledger\Models\LedgerEntry;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\InstallsCommandModules;
use Tests\Support\TestIds;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Numbers within a group: each group counts on its own, a refused command takes its number
 * back with it, a number never changes once saved, a save outside a command is refused, a held group lock ends in
 * the bus's lock timeout, and the cap refuses instead of wrapping. Every command commits for real.
 */
#[TestsMachinery(LockingNumberAllocator::class)]
#[TimeLimit(seconds: 5, reason: 'It waits out a lock held on a second PostgreSQL connection.')]
final class LockingNumberAllocatorTest extends TestCase
{
    use CommitsHookRecords;
    use InstallsCommandModules;

    private const array TABLES = ['number_groups'];

    /**
     * Rules, which the Notes test module requires.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    private CommandBus $commands;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLedgerTables();
        $this->bootModules(LedgerDomain::class);
        $this->app->make(OutsideCommandAllowance::class)->forbid();
        GlobalGroup::create();
        $this->journal->actAsUserId(TestIds::of(1));
        $this->commands = $this->app->make(CommandBus::class);
    }

    protected function tearDown(): void
    {
        $this->emptyTables('ledger_entries', 'ledgers');

        parent::tearDown();
    }

    public function test_each_group_counts_separately(): void
    {
        $first = $this->commands->run(new OpenLedgerCommand('first'))->get();
        $second = $this->commands->run(new OpenLedgerCommand('second'))->get();

        $this->assertSame(
            [1, 2],
            [Ledger::query()->findOrFail($first)->number, Ledger::query()->findOrFail($second)->number],
        );

        $this->assertSame(1, $this->commands->run(new WriteEntryCommand($first, 'a'))->get());
        $this->assertSame(2, $this->commands->run(new WriteEntryCommand($first, 'b'))->get());
        $this->assertSame(1, $this->commands->run(new WriteEntryCommand($second, 'c'))->get());
    }

    public function test_a_refused_command_takes_its_number_back_with_it(): void
    {
        $ledger = $this->commands->run(new OpenLedgerCommand('ledger'))->get();

        try {
            $this->commands->run(new WriteEntryCommand($ledger, 'refused', isRefusedAfterSave: true));
            $this->fail('The write was not refused.');
        } catch (EntryRefused) {
            $this->assertSame(0, LedgerEntry::query()->count());
        }

        $this->assertSame(1, $this->commands->run(new WriteEntryCommand($ledger, 'kept'))->get());
    }

    public function test_a_saved_number_never_changes(): void
    {
        $ledger = Ledger::query()->findOrFail($this->commands->run(new OpenLedgerCommand('ledger'))->get());
        $ledger->number = 7;

        $this->expectException(NumberChanged::class);

        $ledger->save();
    }

    public function test_a_held_group_lock_ends_in_the_bus_lock_timeout(): void
    {
        $this->app->instance(StackOperationDeadline::class, new StackOperationDeadline(500));
        $ledger = $this->commands->run(new OpenLedgerCommand('ledger'))->get();
        $this->commands->run(new WriteEntryCommand($ledger, 'first'));
        config(['database.connections.second_writer' => config('database.connections.'.config('database.default'))]);
        $secondWriter = DB::connection('second_writer');
        $secondWriter->beginTransaction();
        NumberGroup::on('second_writer')->where('holder_id', $ledger)->locked()->first();

        try {
            $this->app->forgetScopedInstances();
            $this->journal->actAsUserId(TestIds::of(1));
            $this->app->make(CommandBus::class)->run(new WriteEntryCommand($ledger, 'waits'));
            $this->fail('The write did not wait on the held lock.');
        } catch (StackLockTimedOut) {
            $this->assertSame(1, LedgerEntry::query()->count());
        } finally {
            $secondWriter->rollBack();
            DB::purge('second_writer');
        }
    }

    public function test_the_last_number_refuses_instead_of_wrapping(): void
    {
        $ledger = $this->commands->run(new OpenLedgerCommand('ledger'))->get();
        $this->commands->run(new WriteEntryCommand($ledger, 'first'));

        NumberGroup::query()->where('holder_id', $ledger)->update(
            ['last_number' => NumberGroup::LAST_NUMBER_LIMIT],
        );

        $this->expectException(NumberLimitReached::class);

        $this->commands->run(new WriteEntryCommand($ledger, 'past the limit'));
    }

    private function createLedgerTables(): void
    {
        if (Schema::hasTable('ledgers')) {
            return;
        }

        Schema::create('ledgers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('number_group_id')->constrained('number_groups')->restrictOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('title');
            $table->timestamps();
            $table->unique(['number_group_id', 'number']);
        });

        Schema::create('ledger_entries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('ledger_id')->constrained('ledgers')->cascadeOnDelete();
            $table->foreignUlid('number_group_id')->constrained('number_groups')->restrictOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('text');
            $table->timestamps();
            $table->unique(['number_group_id', 'number']);
        });
    }
}
