<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Runs;

use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Bus\Middleware\RefuseByStackMiddleware;
use App\Engine\Options\None;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageHandler;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Runs\ScriptCommandSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptCommandSource::class)]
final class ScriptCommandSourceTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    /**
     * What the guard says when it refuses a message.
     */
    private const string REFUSAL = 'Not now.';

    /**
     * A script that refuses every message of its writer.
     */
    private const string GUARD = "USE Journal.Inboxes.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON CreateMessageRequested AS hook\n  DENY \"".self::REFUSAL."\"\nEND\n";

    public function test_a_message_reads_the_stack_of_its_writer_only_while_a_script_waits_for_it(): void
    {
        $this->dispatch(new PushRootStatesCommand($this->actor()->actorId()));

        $this->assertSame([], $this->queriesOn('actor_frames', $this->requestMessage(...)));

        $scriptId = $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Guard', source: self::GUARD)),
        )->id;

        $refusal = null;

        try {
            $this->requestMessage();
        } catch (CommandRefusedByState $refused) {
            $refusal = $refused;
        }

        $this->assertSame(self::REFUSAL, $refusal?->getMessage());

        $this->dispatch(new DeleteScriptCommand($scriptId));

        $this->assertSame([], $this->queriesOn('actor_frames', $this->requestMessage(...)));
    }

    /**
     * Asks the stack of the acting actor whether a message may be written, without writing it.
     */
    private function requestMessage(): void
    {
        $command = new CreateMessageCommand('inbox', CreateMessageData::new('Hello'));
        $call = new CommandCall($command, CreateMessageHandler::class);

        $this->app->make(RefuseByStackMiddleware::class)->handle($call, static fn (): bool => true);
    }
}
