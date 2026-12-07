<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Inputs\TerminalWorkRequested;
use App\Drivers\Hooks\DriverCapability;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Enums\RewriteSupport;
use App\Http\Hooks\AgentStateMachine;
use App\Http\Responses\PlainTextResponse;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\HookReply;
use App\States\StackAccess;
use App\States\StackRestorer;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\StackOperationDeadline;
use Illuminate\Http\Response;
use Illuminate\Support\Sleep;

final readonly class TerminalWake
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentStackRecordResolver $record,

        // ----------[ Dependencies ]----------

        private StackAccess $access,
        private StackRestorer $restorer,
        private AgentStateMachine $machine,
        private StackOperationDeadline $deadline,
        private int $waitSeconds = 240,

    ) {}

    /**
     * The work that waited for the terminal, or no content when none came before the wait ran out.
     */
    public function response(): Response
    {
        $work = $this->wait();

        if ($work === null) {
            return new Response('', Response::HTTP_NO_CONTENT);
        }

        return new PlainTextResponse($work);
    }

    private function wait(): string|null
    {
        $target = $this->access->target();
        $session = AgentSessionResolver::one($target->sessionId)->resolve();

        if ($session->terminal_name === null) {
            return null;
        }

        $until = hrtime(true) + $this->waitSeconds * 1_000_000_000;

        do {
            $record = $this->record->activeFor($target)->resolve();

            if ($record->isEmpty()) {
                return null;
            }

            $stack = $this->restorer->restore($record->get()->frames, $target);

            if ($stack->hasWaitingTerminalWork()) {
                return $this->take();
            }

            if ($this->hasReachedDeadline($until)) {
                return null;
            }

            Sleep::sleep(1);
        } while (true);
    }

    private function take(): string|null
    {
        $input = new TerminalWorkRequested($this->access->hookIdentity());

        $capabilities = new DriverCapability(
            'journal',
            'journal/terminal-wake-v1',
            [$input->methodName()],
            RewriteSupport::NeedsApproval,
        );

        $reply = $this->machine->reply($input, $capabilities, $this->deadline, $this->render(...));

        if ($this->hasNoTerminal($reply)) {
            return $reply->stderr;
        }

        return null;
    }

    private function render(HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        if (! $reply->isRefused()) {
            return DriverReply::emptyObject();
        }

        $work = $texts->render($reply->decision->refusalReason());

        return DriverReply::refusedOnStandardError($work);
    }

    private function hasReachedDeadline(mixed $until): bool
    {
        return hrtime(true) >= $until;
    }

    private function hasNoTerminal(\App\Drivers\Hooks\DriverReply $reply): bool
    {
        return $reply->exitCode === 2;
    }
}
