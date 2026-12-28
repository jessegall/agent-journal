<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\StartedAgentStepShown;
use Domain\Chat\Support\CurrentToolWords;
use Domain\Chat\Support\StartedAgentCache;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the words for each step of a child agent to whom it works for: the tool it starts to use, and that it thinks
 * again once the tool is done.
 */
#[DisplayOnly]
final readonly class ShowStartedAgentStep implements NewestDisplay
{
    public function __construct(private StartedAgentCache $agents, private Dispatcher $events) {}

    /**
     * Shows the step of a tool call the child agent made itself; any other call changes how it stands, which pages
     * read.
     */
    public function handle(HookCalled $call): void
    {
        if (self::shownBy($call)->isEmpty()) {
            return;
        }

        $words = self::toolWordsOf($call);
        $line = $words->getOrElse(__('chat.agent_bar.thinking_label'));

        foreach ($this->agents->ownerOf($call->actorId) as $agent) {
            $this->events->dispatch(
                new StartedAgentStepShown($agent->userId, $agent->agentId, $call->hookId, $line, $words->isEmpty()),
            );
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (! $event instanceof HookCalled) {
            return new None();
        }

        if (! $event->isToolRequest() && ! $event->isToolFinish()) {
            return new None();
        }

        return new Some($event->actorId);
    }

    /**
     * What the tool does that the agent starts to use; none when it thinks again, or the journal refused the tool.
     *
     * @param  HookCalled  $call
     * @return Option<string>
     */
    private static function toolWordsOf(HookCalled $call): Option
    {
        return $call->toolType
            ->filter(static fn (): bool => $call->isToolRequest() && ! $call->decision->is(HookDecision::Deny))
            ->map(CurrentToolWords::of(...));
    }
}
