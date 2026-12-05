<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\AgentStateMachine;
use App\Agents\Inputs\TerminalWorkRequested;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRow;
use App\Drivers\Hooks\DriverCapabilities;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Enums\RewriteSupport;
use App\States\HookReply;
use App\States\StackAccess;
use App\States\StackRestorer;
use App\Support\StackOperationDeadline;
use Illuminate\Support\Sleep;

final readonly class TerminalWake
{
    public function __construct(
        private StackAccess $access,
        private StackRestorer $restorer,
        private AgentStateMachine $machine,
        private StackOperationDeadline $deadline,
        // The signed call must still be fresh when waiting work is taken.
        private int $waitSeconds = 240,
    ) {}

    public function wait(): string|null
    {
        $target = $this->access->target();
        $session = AgentSession::findById($target->sessionId);

        if ($session->terminal_name === null) {
            return null;
        }

        $until = hrtime(true) + $this->waitSeconds * 1_000_000_000;

        do {
            $row = AgentStackRow::findActiveFor($target);

            if ($row->isEmpty()) {
                return null;
            }

            $stack = $this->restorer->restore($row->get()->frames, $target);

            if ($stack->hasWaitingTerminalWork()) {
                return $this->take();
            }

            if (hrtime(true) >= $until) {
                return null;
            }

            Sleep::sleep(1);
        } while (true);
    }

    private function take(): string|null
    {
        $input = new TerminalWorkRequested($this->access->hookIdentity());

        $capabilities = new DriverCapabilities(
            'journal',
            'journal/terminal-wake-v1',
            [$input->methodName()],
            RewriteSupport::NeedsApproval,
        );

        $reply = $this->machine->reply($input, $capabilities, $this->deadline, $this->render(...));

        if ($reply->exitCode === 2) {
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
}
