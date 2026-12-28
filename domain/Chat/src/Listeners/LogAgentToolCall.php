<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Dto\PreviewLine;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Support\MarkPreviewFilter;

/**
 * Shows each tool an agent requests in the status line of its chats, and of a shell call the command it runs. The commands
 * of a line that runs longer show there as they start.
 */
#[DisplayOnly]
final readonly class LogAgentToolCall
{
    public function __construct(private AgentActivityFeed $feed, private MarkPreviewFilter $previews) {}

    /**
     * Adds the requested tool to the activities of its agent; one the journal refused never ran.
     */
    public function handle(HookCalled $call): void
    {
        if (! $call->isToolRequest() || $call->decision->is(HookDecision::Deny)) {
            return;
        }

        $origin = new RunOrigin($call->runId, $call->actorId, $call->subject);

        foreach ($call->toolName as $toolName) {
            $line = $call->shell
                ->map(fn (ShellCall $shell): PreviewLine => $this->previews->runningLine($shell->command))
                ->getOrCall(fn (): PreviewLine => $this->previews->toolLine($toolName));

            $this->feed->add($origin, ChatAgentActivityData::ofLine($call->hookId, $call->actorId, $line));
        }
    }
}
