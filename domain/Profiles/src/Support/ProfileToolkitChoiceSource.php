<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Options\Option;
use Domain\Profiles\Images\ProfileImageReader;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ToolkitChoice;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Toolkits\Contracts\ToolkitChoiceSource;
use Override;

/**
 * The toolkits the profiles have chosen for their agents.
 */
final readonly class ProfileToolkitChoiceSource implements ToolkitChoiceSource
{
    public function __construct(private ProfileImageReader $images) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countsOf(array $keys): array
    {
        $counts = array_fill_keys($keys, 0);

        foreach (ToolkitSelection::query()->usingAnyKey($keys)->get() as $selection) {
            foreach (array_intersect($keys, $selection->applied_keys) as $key) {
                $counts[$key]++;
            }
        }

        return $counts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function usersOf(string $key, int $limit): array
    {
        $selections = ToolkitSelection::query()->usingKey($key)->orderedByProfile()->take($limit)->get();

        return $selections->load('latestChoice')->map(self::nameOf(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holders(): array
    {
        return $this->images->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pinsOfActor(string $actorId): Option
    {
        return Profile::query()
            ->offered()
            ->forAgent($actorId)
            ->option()
            ->flatMap(self::selectionOf(...))
            ->flatMap(self::appliedChoiceOf(...))
            ->map(self::pinsOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function appliedDigests(): array
    {
        $digests = [];

        foreach (ToolkitSelection::query()->get() as $selection) {
            foreach ($selection->applied_digest as $digest) {
                $digests[] = $digest;
            }
        }

        return $digests;
    }

    /**
     * The name of the profile the selection was last saved under.
     */
    private static function nameOf(ToolkitSelection $selection): string
    {
        return $selection->latestChoice->profile_name;
    }

    /**
     * The profile's selection in use, when it holds any toolkit.
     *
     * @param  Profile  $profile
     * @return Option<ToolkitSelection>
     */
    private static function selectionOf(Profile $profile): Option
    {
        return ToolkitSelection::query()->forProfile($profile->id)->withToolkits()->option();
    }

    /**
     * The choice the selection applied.
     *
     * @param  ToolkitSelection  $selection
     * @return Option<ToolkitChoice>
     */
    private static function appliedChoiceOf(ToolkitSelection $selection): Option
    {
        return $selection->firstChoicesNumbered($selection->applied_version);
    }

    /**
     * The pins of the choice's toolkits.
     *
     * @param  ToolkitChoice  $choice
     * @return list<string>
     */
    private static function pinsOf(ToolkitChoice $choice): array
    {
        return $choice->manifest->pins();
    }
}
