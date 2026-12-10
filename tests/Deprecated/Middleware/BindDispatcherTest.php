<?php

declare(strict_types=1);

namespace Tests\Deprecated\Middleware;

use App\Deprecated\Actors\Exceptions\ActorContextMissing;
use App\Deprecated\Bus\CommandScope;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Exceptions\CommandDispatcherMissing;
use App\Deprecated\Bus\Exceptions\CommandNotRegistered;
use App\Deprecated\Bus\Middleware\AdmitStack;
use App\Deprecated\Bus\Middleware\BindDispatcher;
use App\Deprecated\Bus\MiddlewareDeclaration;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Fixtures\Modules\Notes\Middleware\RecordDispatcher;
use Tests\Fixtures\Modules\Notes\Middleware\UppercasesText;
use Tests\Deprecated\Support\Bus\RunsModuleCommands;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * The bus binds the request's actor to every command it runs: middleware and handler read it from the
 * command, the caller's own object stays unbound, a replacement is bound to the same actor, and a call without an
 * actor is refused where the dispatcher is bound.
 */
#[TestsMiddleware(BindDispatcher::class)]
final class BindDispatcherTest extends TestCase
{
    use RunsModuleCommands;

    /**
     * None at the start: the test modules' table is made as a test sets up and emptied when it ends.
     */
    private const array TABLES = [];

    private const string DISPATCH_STEP = 'dispatched by user:%s';

    public function test_a_command_without_an_actor_runs_nothing(): void
    {
        $this->installCommandModules();

        $this->expectException(ActorContextMissing::class);

        $this->app->make(CommandBus::class)->run(new WriteNoteCommand('never'));
    }

    public function test_the_command_passed_on_reports_the_requests_actor_and_the_callers_object_stays_unbound(): void
    {
        $steps = $this->installCommandModules(
            MiddlewareDeclaration::inside(RecordDispatcher::class, CommandScope::command(WriteNoteCommand::class)),
        );
        $this->journal->actAsUserId(TestId::of(1));
        $note = new WriteNoteCommand('bound');

        $this->app->make(CommandBus::class)->run($note);

        $this->assertContains(sprintf(self::DISPATCH_STEP, TestId::of(1)), $steps->steps);
        $this->expectException(CommandDispatcherMissing::class);
        $note->actor();
    }

    public function test_a_replaced_command_is_bound_to_the_calls_actor(): void
    {
        $steps = $this->installCommandModules(
            MiddlewareDeclaration::around(UppercasesText::class, CommandScope::command(WriteNoteCommand::class)),
            MiddlewareDeclaration::inside(RecordDispatcher::class, CommandScope::command(WriteNoteCommand::class)),
        );
        $this->journal->actAsUserId(TestId::of(1));

        $this->app->make(CommandBus::class)->run(new WriteNoteCommand('loud'));

        $this->assertContains(sprintf(self::DISPATCH_STEP, TestId::of(1)), $steps->steps);
    }

    public function test_a_call_without_an_actor_is_refused_where_the_dispatcher_is_bound_before_the_stack(): void
    {
        $this->installCommandModules();

        $refusal = null;

        try {
            $this->app->make(CommandBus::class)->run(new WriteNoteCommand('never'));
        } catch (ActorContextMissing $missing) {
            $refusal = $missing;
        }

        $this->assertInstanceOf(ActorContextMissing::class, $refusal);
        $steps = array_column($refusal->getTrace(), 'class');
        $this->assertContains(BindDispatcher::class, $steps);
        $this->assertNotContains(AdmitStack::class, $steps);
    }

    public function test_an_unknown_command_without_an_actor_is_refused_as_unknown_first(): void
    {
        $this->expectException(CommandNotRegistered::class);

        $this->app->make(CommandBus::class)->run(new WriteNoteCommand('unknown'));
    }
}
