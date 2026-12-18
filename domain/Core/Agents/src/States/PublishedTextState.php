<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\PublishedTextReader;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Scripting\AgentRecipient;

/**
 * Gives an agent that runs in a place of its own the journal's text at the start of each turn, and a newer pinned text
 * at its next tool.
 */
#[State(AgentRecipient::class, 'agents.published_text', isBesideParent: true, uniqueBy: [])]
final class PublishedTextState extends ActorState
{
    /**
     * The digest of the text the agent was last given; none before the first.
     *
     * @var Option<string>
     */
    public Option $sentTextDigest;

    public function __construct(private readonly PublishedTextReader $publishedText) {}

    // ----------[ Hooks ]----------

    /**
     * Gives the agent the journal's text when its turn starts.
     *
     * @param  HookCall  $call
     * @return list<ContextLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        if ($this->runsOutsideContainer()) {
            $text = $this->publishedText->textOf($this->actorId);

            $this->sentTextDigest = $text->map(self::digestOf(...));

            return $text->map(self::contextLinesOf(...))->getOrElse([]);
        }

        return [];
    }

    /**
     * Gives the agent a pinned text newer than the one it was given.
     *
     * @param  HookCall  $call
     * @return list<ContextLine>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        if ($this->runsOutsideContainer()) {
            $pinned = $this->publishedText->pinnedTextOf($this->actorId);

            foreach ($pinned->filter($this->isNewer(...)) as $text) {
                $this->sentTextDigest = new Some(self::digestOf($text));

                return self::contextLinesOf($text);
            }
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the agent's driver works outside the agent's container, such as a terminal on the user's machine, where
     * the journal's files are not mounted and its text comes with the hooks.
     */
    private function runsOutsideContainer(): bool
    {
        $agent = Agent::query()->forActorIds([$this->actorId])->option();

        return $agent->filter(self::worksOutsideAgentContainer(...))->isDefined();
    }

    /**
     * Whether the agent's driver works outside its container.
     */
    private static function worksOutsideAgentContainer(Agent $agent): bool
    {
        return ! $agent->driver::worksInAgentContainer();
    }

    /**
     * Whether the text differs from the one the agent was last given.
     */
    private function isNewer(string $text): bool
    {
        $digest = self::digestOf($text);

        return $this->sentTextDigest->select($digest)->isEmpty();
    }

    /**
     * The digest of a text.
     */
    private static function digestOf(string $text): string
    {
        return hash('sha256', $text);
    }

    /**
     * The text as the lines the agent is given.
     *
     * @param  string  $text
     * @return list<ContextLine>
     */
    private static function contextLinesOf(string $text): array
    {
        return [
            new ContextLine($text),
        ];
    }
}
