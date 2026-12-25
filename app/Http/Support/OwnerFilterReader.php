<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\RecordTally;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\AudienceReader;
use App\Http\Dto\ChosenOwners;
use App\Http\Dto\OwnerFilter;
use App\Http\Dto\OwnerGroup;
use App\Http\Dto\OwnerGroupAgent;
use App\Http\Dto\OwnerGroupTally;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads what the records of a list can be narrowed to by whose they are, and which of it the address names.
 */
final readonly class OwnerFilterReader
{
    public function __construct(private OwnerGroupReader $ownerGroups, private AudienceReader $audiences) {}

    /**
     * The groups with records in the list, and the one with the key; none is chosen when the list has no such group.
     *
     * @param  ListSource<covariant object>  $source
     * @param  literal-string  $ownerColumn
     * @param  Closure(Builder<covariant Model>): mixed  $scope  narrows the list to what the page is about
     * @param  string  $chosenKey
     * @return OwnerFilter
     */
    public function read(ListSource $source, string $ownerColumn, Closure $scope, string $chosenKey): OwnerFilter
    {
        $choices = $this->choicesOf($source->tallies([$ownerColumn], $scope));

        $chosen = Option::fromValue(
            array_find($choices, static fn (OwnerGroupTally $choice): bool => $choice->group->key === $chosenKey),
        );

        return new OwnerFilter($choices, $chosen->map($this->chosenOf(...)));
    }

    /**
     * The groups the counted owners stand under, in their order.
     *
     * @param  list<RecordTally>  $tallies
     * @return list<OwnerGroupTally>
     */
    private function choicesOf(array $tallies): array
    {
        $groups = $this->ownerGroups->groupsOf(array_map(OwnerGroupReader::ownerOf(...), $tallies));
        $tallied = [];

        foreach ($tallies as $tally) {
            $group = $groups[OwnerGroupReader::ownerOf($tally)];

            $tallied[$group->key]['group'] = $group;
            $tallied[$group->key]['tallies'][] = $tally;
        }

        return OwnerGroupTally::inOrder(array_map(
            static fn (array $one): OwnerGroupTally => new OwnerGroupTally(
                $one['group'],
                None::create(),
                $one['tallies'],
            ),
            array_values($tallied),
        ));
    }

    /**
     * The choice with what is shared with its agent.
     */
    private function chosenOf(OwnerGroupTally $choice): ChosenOwners
    {
        $ownerIds = array_map(static fn (array $values): string => $values[0] ?? OwnerGroupReader::NOBODY, $choice->values());
        $agent = $choice->group->agent->filter(static fn (): bool => ! $choice->group->isGone);

        return new ChosenOwners(
            $choice->group,
            $ownerIds,
            $agent->map(static fn (OwnerGroupAgent $one): OwnerGroup => OwnerGroupReader::sharedWith($one)),
            $agent->map(fn (OwnerGroupAgent $one): array => $this->audiences->audiencesOf($one->actorId))->getOrElse([]),
        );
    }
}
