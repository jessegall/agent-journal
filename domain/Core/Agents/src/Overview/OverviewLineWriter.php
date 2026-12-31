<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Options\Option;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WalkedAgentReader;

/**
 * Writes the line that sends an agent to its overview, with what its program needs to give it the whole overview.
 */
final readonly class OverviewLineWriter
{
    public function __construct(private WalkedAgentReader $agents) {}

    /**
     * The line an agent reads at the start of a session.
     */
    public function lineFor(string $actorId): string
    {
        return $this->withLongOutputWords('agents.prompts.read_overview', $actorId);
    }

    /**
     * The line an agent reads when it takes up a session again after messages came while it ran on another program.
     */
    public function lineForReturn(string $actorId, int $missed): string
    {
        return $this->withLongOutputWords('agents.prompts.read_overview_back', $actorId, $missed);
    }

    /**
     * The refusal of a stop until such an agent read its overview.
     */
    public function refusalOfStopFor(string $actorId): string
    {
        return $this->withLongOutputWords('agents.prompts.read_overview_before_stop', $actorId);
    }

    /**
     * The refusal of a tool until the agent read its overview.
     */
    public function refusalFor(string $actorId): string
    {
        return $this->withLongOutputWords('agents.prompts.read_overview_first', $actorId);
    }

    /**
     * The text, in the form for that many, followed by what the program of the agent has to do for a long output.
     */
    private function withLongOutputWords(string $textKey, string $actorId, int $count = 1): string
    {
        $words = $this->agents->agentOf($actorId)->flatMap(self::longOutputWordsOf(...));

        return implode(' ', [trans_choice($textKey, $count, ['tool' => ReadOverviewTool::NAME]), ...$words]);
    }

    /**
     * What the program of the agent has to do for a long output; none for one that lets it through by itself.
     *
     * @param  Agent  $agent
     * @return Option<string>
     */
    private static function longOutputWordsOf(Agent $agent): Option
    {
        return new ($agent->driver::provider())()->longOutputWords();
    }
}
