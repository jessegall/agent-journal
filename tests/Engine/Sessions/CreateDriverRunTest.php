<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CloseWorkScope\CloseWorkScopeCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\WorkScopeClosed;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateDriverRunCommand::class)]
final class CreateDriverRunTest extends EngineTestCase
{
    /**
     * The migration that gives the open runs their period of work.
     */
    private const string MIGRATION = 'app/Engine/Sessions/migrations/2027_01_06_110000_create_work_scopes.php';

    public function test_a_run_opens_for_the_actor_under_the_hash_of_its_token(): void
    {
        $actorId = $this->actor()->actorId();

        $this->recordEvents();

        $command = new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('token'), StreamJsonDriver::class, DriverRunType::Terminal, workingFolder: new Some('/work'));
        $created = $this->dispatch($command);

        $run = DriverRun::query()->findOrFail($created->id);

        $this->assertSame([$actorId, 'inbox:chat', DriverRun::hashOf('token')], [
            $run->actor_id,
            $run->subject,
            $run->token_hash,
        ]);

        $this->assertSame(StreamJsonDriver::class, $run->driver);
        $this->assertSame(DriverRunType::Terminal, $run->type);
        $this->assertSame('/work', $run->working_folder->get());
        $this->assertFalse($run->is_ended);
        $this->assertRaised(DriverRunStarted::class);
    }

    public function test_a_run_is_guarded_only_while_the_switch_is_on(): void
    {
        $actorId = $this->actor()->actorId();
        $guarded = $this->runOf($actorId, 'chat');

        config()->set('journal.hooks.guards_runs', false);

        $open = $this->runOf($actorId, 'other');

        $this->assertTrue(DriverRun::query()->findOrFail($guarded->id)->is_guarded);
        $this->assertFalse(DriverRun::query()->findOrFail($open->id)->is_guarded);
    }

    public function test_the_runs_of_one_period_share_its_scope_and_a_closed_one_gives_the_next_run_a_new_one(): void
    {
        $actorId = $this->actor()->actorId();

        $first = $this->runOf($actorId, 'chat');
        $second = $this->runOf($actorId, 'chat');
        $elsewhere = $this->runOf($actorId, 'other');

        $workScopeId = $first->work_scope_id->get();

        $this->assertSame($workScopeId, $second->work_scope_id->get());
        $this->assertNotSame($workScopeId, $elsewhere->work_scope_id->get());

        $this->recordEvents();

        $this->dispatch(new CloseWorkScopeCommand($workScopeId));
        $this->dispatch(new CloseWorkScopeCommand($workScopeId));

        $next = $this->runOf($actorId, 'chat');

        $this->assertRaised(WorkScopeClosed::class);
        $this->assertNotSame($workScopeId, $next->work_scope_id->get());
        $this->assertSame($workScopeId, $second->refresh()->work_scope_id->get());
    }

    public function test_a_new_run_ends_the_one_the_actor_still_had_open_on_the_same_work(): void
    {
        $actorId = $this->actor()->actorId();
        $earlier = $this->runOf($actorId, 'chat');
        $elsewhere = $this->runOf($actorId, 'other');

        $this->recordEvents();

        $newest = $this->runOf($actorId, 'chat');

        $this->assertRaised(DriverRunEnded::class);
        $this->assertTrue($earlier->refresh()->is_ended);
        $this->assertFalse($elsewhere->refresh()->is_ended);
        $this->assertFalse($newest->is_ended);
    }

    public function test_a_new_run_goes_on_for_the_one_that_was_cut_off_on_the_same_subject(): void
    {
        $actorId = $this->actor()->actorId();
        $here = $this->runOf($actorId, 'chat');
        $elsewhere = $this->runOf($actorId, 'other');

        $this->dispatch(new CutOffDriverRunCommand($actorId, $here->id));
        $this->dispatch(new CutOffDriverRunCommand($actorId, $elsewhere->id));

        $this->runOf($actorId, 'chat');

        $this->assertFalse($here->refresh()->is_to_go_on);
        $this->assertTrue($elsewhere->refresh()->is_to_go_on);
    }

    public function test_the_runs_that_are_open_at_the_update_get_a_scope_and_those_that_ended_do_not(): void
    {
        $actorId = $this->actor()->actorId();
        $ended = $this->runOf($actorId, 'chat');

        $this->dispatch(new EndDriverRunCommand($ended->id));

        $open = $this->runOf($actorId, 'chat');

        Schema::table('driver_runs', static fn (Blueprint $table) => $table->dropConstrainedForeignId('work_scope_id'));

        Schema::drop('work_scopes');

        $migration = require base_path(self::MIGRATION);

        $migration->up();

        $this->assertTrue($ended->refresh()->work_scope_id->isEmpty());
        $this->assertSame($open->refresh()->work_scope_id->get(), $this->runOf($actorId, 'chat')->work_scope_id->get());
    }

    /**
     * A new run of the actor in the inbox.
     */
    private function runOf(string $actorId, string $inboxId): DriverRun
    {
        $tokenHash = DriverRun::hashOf(Str::random());

        $created = $this->dispatch(
            new CreateDriverRunCommand($actorId, $inboxId, $tokenHash, StreamJsonDriver::class),
        );

        return DriverRun::query()->findOrFail($created->id);
    }
}
