<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Terminals\Commands\EndTerminalQuestion\EndTerminalQuestionCommand;
use Domain\Terminals\Commands\OpenTerminalQuestion\OpenTerminalQuestionCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Follows what the driver of a terminal asks its user there with a tool of its own.
 */
final readonly class FollowTerminalQuestion
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Keeps the question once the driver may ask it, and ends it when it was answered or the turn is another.
     */
    public function handle(HookCalled $call): void
    {
        if ($call->isToolRequest()) {
            $this->openQuestionOf($call);

            return;
        }

        if (! self::endsQuestion($call)) {
            return;
        }

        foreach (TerminalChat::query()->forRun($call->runId)->askingUser()->option() as $chat) {
            $this->commands->dispatch(new EndTerminalQuestionCommand($chat->id));
        }
    }

    /**
     * Keeps what the call asks the user, unless the journal refused the call.
     */
    private function openQuestionOf(HookCalled $call): void
    {
        foreach ($call->question->filterNot(static fn (): bool => $call->decision->isRefusal()) as $question) {
            foreach (TerminalChat::query()->forRun($call->runId)->option() as $chat) {
                $this->commands->dispatch(new OpenTerminalQuestionCommand($chat->id, $question));
            }
        }
    }

    /**
     * Whether no question of the driver is open after the call: the tool that asked it finished, or a session or a turn
     * starts or ends.
     */
    private static function endsQuestion(HookCalled $call): bool
    {
        $isAnswered = $call->isToolFinish() && $call->question->isDefined();

        return $isAnswered || $call->isSessionStart() || $call->isPrompt() || $call->isStop() || $call->isSessionEnd();
    }
}
