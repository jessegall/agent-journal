<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Machinery\Numbers;

use App\Access\Exceptions\StackLockTimedOut;
use App\Bus\Contracts\CommandBus;
use App\Bus\OutsideCommandAllowance;
use App\Models\Support\Exceptions\NumberChanged;
use App\Models\Support\Numbers\LockingNumberAllocator;
use App\Records\Exceptions\NumberLimitReached;
use App\Records\Models\NumberGroup;
use App\Support\StackOperationDeadline;
use Domain\Rules\RulesDomain;
use Domain\Rules\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryCommand;
use Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupCommand;
use Tests\Fixtures\Modules\NumberAllocation\Exceptions\EntryRefused;
use Tests\Fixtures\Modules\NumberAllocation\Models\NumberedEntry;
use Tests\Fixtures\Modules\NumberAllocation\Models\NumberedGroup;
use Tests\Fixtures\Modules\NumberAllocation\NumberAllocationDomain;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\InstallsCommandModules;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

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

        $this->createNumberedGroupTables();
        $this->bootModules(NumberAllocationDomain::class);
        $this->app->make(OutsideCommandAllowance::class)->forbid();
        $this->journal->actAsUserId(TestId::of(1));
        $this->commands = $this->app->make(CommandBus::class);
    }

    protected function tearDown(): void
    {
        $this->emptyTables('numbered_entries', 'numbered_groups');

        parent::tearDown();
    }

    public function test_each_group_counts_separately(): void
    {
        $first = $this->commands->run(new CreateNumberedGroupCommand('first'))->get();
        $second = $this->commands->run(new CreateNumberedGroupCommand('second'))->get();

        $this->assertSame(
            [1, 2],
            [NumberedGroup::query()->findOrFail($first)->number, NumberedGroup::query()->findOrFail($second)->number],
        );

        $this->assertSame(1, $this->commands->run(new CreateNumberedEntryCommand($first, 'a'))->get());
        $this->assertSame(2, $this->commands->run(new CreateNumberedEntryCommand($first, 'b'))->get());
        $this->assertSame(1, $this->commands->run(new CreateNumberedEntryCommand($second, 'c'))->get());
    }

    public function test_a_refused_command_takes_its_number_back_with_it(): void
    {
        $group = $this->commands->run(new CreateNumberedGroupCommand('group'))->get();

        try {
            $this->commands->run(new CreateNumberedEntryCommand($group, 'refused', isRefusedAfterSave: true));
            $this->fail('The write was not refused.');
        } catch (EntryRefused) {
            $this->assertSame(0, NumberedEntry::query()->count());
        }

        $this->assertSame(1, $this->commands->run(new CreateNumberedEntryCommand($group, 'kept'))->get());
    }

    public function test_a_saved_number_never_changes(): void
    {
        $group = NumberedGroup::query()->findOrFail($this->commands->run(new CreateNumberedGroupCommand('group'))->get());
        $group->number = 7;

        $this->expectException(NumberChanged::class);

        $group->save();
    }

    public function test_a_held_group_lock_ends_in_the_bus_lock_timeout(): void
    {
        $this->app->instance(StackOperationDeadline::class, new StackOperationDeadline(500));
        $group = $this->commands->run(new CreateNumberedGroupCommand('group'))->get();
        $this->commands->run(new CreateNumberedEntryCommand($group, 'first'));
        config(['database.connections.second_writer' => config('database.connections.'.config('database.default'))]);
        $secondWriter = DB::connection('second_writer');
        $secondWriter->beginTransaction();
        NumberGroup::on('second_writer')->where('holder_id', $group)->locked()->first();

        try {
            $this->app->forgetScopedInstances();
            $this->journal->actAsUserId(TestId::of(1));
            $this->app->make(CommandBus::class)->run(new CreateNumberedEntryCommand($group, 'waits'));
            $this->fail('The write did not wait on the held lock.');
        } catch (StackLockTimedOut) {
            $this->assertSame(1, NumberedEntry::query()->count());
        } finally {
            $secondWriter->rollBack();
            DB::purge('second_writer');
        }
    }

    public function test_the_last_number_refuses_instead_of_wrapping(): void
    {
        $group = $this->commands->run(new CreateNumberedGroupCommand('group'))->get();
        $this->commands->run(new CreateNumberedEntryCommand($group, 'first'));

        NumberGroup::query()->where('holder_id', $group)->update(
            ['last_number' => NumberGroup::LAST_NUMBER_LIMIT],
        );

        $this->expectException(NumberLimitReached::class);

        $this->commands->run(new CreateNumberedEntryCommand($group, 'past the limit'));
    }

    private function createNumberedGroupTables(): void
    {
        if (Schema::hasTable('numbered_groups')) {
            return;
        }

        Schema::create('numbered_groups', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('number_group_id')->constrained('number_groups')->restrictOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('title');
            $table->timestamps();
            $table->unique(['number_group_id', 'number']);
        });

        Schema::create('numbered_entries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('group_id')->constrained('numbered_groups')->cascadeOnDelete();
            $table->foreignUlid('number_group_id')->constrained('number_groups')->restrictOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('text');
            $table->timestamps();
            $table->unique(['number_group_id', 'number']);
        });
    }
}
