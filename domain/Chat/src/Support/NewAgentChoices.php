<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Contracts\NewAgentChoice;
use Domain\Chat\Data\NewAgentChoiceData;
use Domain\Chat\Exceptions\ChatStartRefused;

/**
 * The choices the other domains add to the start of a chat, in their order. A choice nobody adds, as its domain is off, is
 * refused.
 */
final readonly class NewAgentChoices
{
    public function __construct(private Journal $journal) {}

    /**
     * What is chosen for an agent that is to work by the profile; nothing for none.
     *
     * @param  Option<string>  $profile  the id of the profile
     * @return array<string, string>
     */
    public static function chosenProfile(Option $profile = new None()): array
    {
        return $profile->map(static fn (string $id): array => ['profile' => $id])->getOrElse([]);
    }

    /**
     * What each choice offers.
     *
     * @return list<NewAgentChoiceData>
     */
    public function offers(): array
    {
        return array_map(static fn (NewAgentChoice $choice): NewAgentChoiceData => $choice->offer(), $this->all());
    }

    /**
     * The event groups after which what the choices offer is read again.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array
    {
        $signals = array_map(static fn (NewAgentChoice $choice): array => $choice->reloadSignals(), $this->all());

        return array_values(array_unique(array_merge(...$signals)));
    }

    /**
     * The driver, model and effort the chosen options bring; none when none brings them.
     *
     * @param  array<string, string>  $chosen  the chosen option by the key of its choice
     * @return Option<AgentChoice>
     */
    public function runsOn(array $chosen): Option
    {
        foreach ($this->among($chosen) as $choice) {
            foreach ($choice->runsOn($chosen[$choice->key()]) as $brought) {
                return Option::fromValue($brought);
            }
        }

        return new None();
    }

    /**
     * Gives the agent every chosen option.
     *
     * @param  string  $actorId
     * @param  array<string, string>  $chosen  the chosen option by the key of its choice
     * @return void
     */
    public function giveTo(string $actorId, array $chosen): void
    {
        foreach ($this->among($chosen) as $choice) {
            $choice->giveTo($actorId, $chosen[$choice->key()]);
        }
    }

    /**
     * The choices something was chosen of.
     *
     * @param  array<string, string>  $chosen
     * @return list<NewAgentChoice>
     */
    private function among(array $chosen): array
    {
        $choices = array_filter(
            $this->all(),
            static fn (NewAgentChoice $choice): bool => isset($chosen[$choice->key()]),
        );

        $keys = array_map(static fn (NewAgentChoice $choice): string => $choice->key(), $choices);

        foreach (array_diff(array_keys($chosen), $keys) as $unknown) {
            throw ChatStartRefused::unknownChoice($unknown);
        }

        return array_values($choices);
    }

    /**
     * Every choice, in its order.
     *
     * @return list<NewAgentChoice>
     */
    private function all(): array
    {
        $choices = [...$this->journal->extensions()->implementing(NewAgentChoice::class)->make()];

        usort($choices, static fn (NewAgentChoice $a, NewAgentChoice $b): int => $a->order() <=> $b->order());

        return $choices;
    }
}
