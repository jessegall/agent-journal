<?php

declare(strict_types=1);

namespace Tests\Deprecated\Middleware;

use App\Deprecated\Bus\Contracts\GuardedCommandBus;
use App\Deprecated\Bus\Dtos\GuardedReply;
use App\Deprecated\Bus\Middleware\GuardCommandOrigin;
use App\Deprecated\States\Engine\Enums\CommandOriginStatus;
use PhpOption\None;
use Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesCommand;
use Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Deprecated\Support\Bus\RunsModuleCommands;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * A guarded command asks its origin inside its transaction, before authorization and its handler: an origin still
 * eligible runs it, a stale one or a target gone ends it with nothing written and says why, and a command the guarded
 * one dispatches is never asked again.
 */
#[TestsMiddleware(GuardCommandOrigin::class)]
final class GuardCommandOriginTest extends TestCase
{
    use RunsModuleCommands;

    /**
     * None at the start: the test modules' table is made as a test sets up and emptied when it ends.
     */
    private const array TABLES = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));
    }

    public function test_an_eligible_origin_runs_the_command(): void
    {
        $status = $this->guarded()->runGuarded(
            new WriteNoteCommand('eligible'),
            fn () => CommandOriginStatus::Eligible,
        );

        $this->assertSame([CommandOriginStatus::Eligible, 1], [$status, $this->recordCount()]);
    }

    public function test_a_stale_origin_or_a_target_gone_ends_the_command_with_nothing_written(): void
    {
        $stale = $this->guarded()->runGuarded(new WriteNoteCommand('stale'), fn () => CommandOriginStatus::Stale);
        $gone = $this->guarded()->runGuarded(
            new WriteNoteCommand('gone'),
            fn () => CommandOriginStatus::TargetUnavailable,
        );

        $this->assertSame([CommandOriginStatus::Stale, CommandOriginStatus::TargetUnavailable], [$stale, $gone]);
        $this->assertSame(0, $this->recordCount());
    }

    public function test_an_eligible_command_that_returns_nothing_replies_eligible_with_no_value(): void
    {
        $reply = $this->guarded()->guardedReply(new ClearNotesCommand(), fn () => CommandOriginStatus::Eligible);

        $this->assertEquals(new GuardedReply(CommandOriginStatus::Eligible, None::create()), $reply);
    }

    public function test_a_dropped_origin_replies_its_status_and_the_command_never_runs(): void
    {
        $reply = $this->guarded()->guardedReply(new WriteNoteCommand('stale'), fn () => CommandOriginStatus::Stale);

        $this->assertEquals(new GuardedReply(CommandOriginStatus::Stale, None::create()), $reply);
        $this->assertSame(0, $this->recordCount());
    }

    public function test_the_origin_is_requested_once_for_the_guarded_command_and_never_for_one_it_dispatches(): void
    {
        $requested = 0;

        $this->guarded()->runGuarded(new CopyNoteCommand('nested'), function () use (&$requested): CommandOriginStatus {
            $requested++;

            return CommandOriginStatus::Eligible;
        });

        $this->assertSame(1, $requested);
        $this->assertGreaterThan(0, $this->recordCount());
    }

    private function guarded(): GuardedCommandBus
    {
        return $this->app->make(GuardedCommandBus::class);
    }
}
