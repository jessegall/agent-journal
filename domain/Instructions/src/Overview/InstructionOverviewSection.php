<?php

declare(strict_types=1);

namespace Domain\Instructions\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\Option;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Instructions\Instructions\UserInstructionSource;
use Illuminate\Support\Str;
use Override;

/**
 * The instructions of users in an agent's overview that its published text does not hold yet, such as one that was just
 * approved. So an agent follows each from its next look at the overview, whatever it runs on.
 */
final readonly class InstructionOverviewSection implements OverviewSection
{
    public function __construct(
        private InstructionComposer $composer,
        private UserInstructionSource $written,
        private PublishedTextReader $published,
        private AgentsApi $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('instructions.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 250;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $pieces = $this->composer->readingOrderOf($this->written, $actor);

        if ($pieces === []) {
            return [];
        }

        $given = $this->givenTextOf($actor);
        $missing = array_filter($pieces, self::isMissing($given, ?));

        return array_values(array_map(static fn (Instruction $piece): string => trim($piece->text), $missing));
    }

    /**
     * Whether the text the agent was given does not hold the piece.
     *
     * @param  Option<string>  $given
     * @param  Instruction  $piece
     * @return bool
     */
    private static function isMissing(Option $given, Instruction $piece): bool
    {
        $text = trim($piece->text);

        return $given->filter(Str::contains(?, $text))->isEmpty();
    }

    /**
     * The text the agent was given: in its overview on a user's machine, and in a container in the files of the version
     * it has in use, which is none before its first.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    private function givenTextOf(Actor $actor): Option
    {
        $inContainer = $this->agents->findFirst(AgentFilters::forActors($actor->actorId()))
            ->filter(static fn (AgentContract $agent): bool => $agent->worksInAgentContainer);

        if ($inContainer->isDefined()) {
            return $this->published->pinnedTextOf($actor->actorId());
        }

        return $this->published->textOf($actor->actorId());
    }
}
