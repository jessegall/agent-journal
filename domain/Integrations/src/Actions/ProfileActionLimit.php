<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Contracts\ActionLimit;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * Keeps an agent to the actions its profile names of an integration. An integration its profile names nothing of is not
 * limited, and one that is named as asking first always waits for the owner of its account.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileActionLimit implements ActionLimit
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keep(string $actorId, array $offers): array
    {
        foreach ($this->profiles->findFirst(ProfileFilters::forAgent($actorId)) as $profile) {
            $asking = $profile->grantedValues(ActionApprovalGrant::KEY, OfferedActionReader::TOOL);
            $reading = $profile->grantedValues(ReadActionsGrant::KEY, OfferedActionReader::TOOL);

            $kept = array_filter($offers, self::isNamed(?, [...$asking, ...$reading]));

            return array_values(array_map(self::asNamed(?, $asking), $kept));
        }

        return $offers;
    }

    /**
     * Whether the action is among the names, or none of its integration is.
     *
     * @param  OfferedAction  $offer
     * @param  list<string>  $names
     * @return bool
     */
    private static function isNamed(OfferedAction $offer, array $names): bool
    {
        $isLimited = array_any($names, static fn (string $name): bool => str_starts_with($name, "{$offer->accountId}/"));

        return ! $isLimited || in_array($offer->reference(), $names, true);
    }

    /**
     * The action, which waits for approval when its name is among those that ask first.
     *
     * @param  OfferedAction  $offer
     * @param  list<string>  $asking
     * @return OfferedAction
     */
    private static function asNamed(OfferedAction $offer, array $asking): OfferedAction
    {
        if (in_array($offer->reference(), $asking, true)) {
            return $offer->withApproval();
        }

        return $offer;
    }
}
