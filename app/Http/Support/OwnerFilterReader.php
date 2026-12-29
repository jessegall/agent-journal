<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Domains\RecordTally;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\AudienceReader;
use App\Http\Dto\ChosenOwnerGroup;
use App\Http\Dto\OwnerFilter;
use App\Http\Dto\OwnerGroup;
use App\Http\Dto\OwnerGroupTally;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads what the records of a list can be narrowed to by whose they are, and which of it the address names.
 */
#[ReadsWholeTable('it counts every record of every owner for the filter of a list page')]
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
        $choices = [];

        foreach ($tallies as $tally) {
            $group = $groups[OwnerGroupReader::ownerOf($tally)];

            $tallied[$group->key]['group'] = $group;
            $tallied[$group->key]['tallies'][] = $tally;
        }

        foreach ($tallied as $one) {
            $choices[] = new OwnerGroupTally($one['group'], $one['tallies']);
        }

        return OwnerGroupTally::inOrder($choices);
    }

    /**
     * The choice with what is shared with its agent.
     */
    private function chosenOf(OwnerGroupTally $choice): ChosenOwnerGroup
    {
        $ownerIds = array_map(
            static fn (array $values): string => $values[0] ?? OwnerGroupReader::NOBODY,
            $choice->values(),
        );

        foreach ($choice->group->agent->filterNot(static fn (): bool => $choice->group->isGone) as $agent) {
            $audiences = $this->audiences->audiencesOf($agent->actorId);
            $sharedGroup = new Some(OwnerGroup::sharedWith($agent));

            return new ChosenOwnerGroup($choice->group, $ownerIds, $audiences, $sharedGroup);
        }

        return new ChosenOwnerGroup($choice->group, $ownerIds);
    }
}
