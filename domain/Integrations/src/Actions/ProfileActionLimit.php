<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Contracts\ActionLimit;
use Domain\Profiles\Contracts\AgentAccessReader;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * Keeps an agent to the actions each profile that holds it names of an integration, its own and those of the agents above
 * it in the same driver. An integration a profile names nothing of is not limited by that profile, and an action that is
 * named as asking first always waits for the owner of its account.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileActionLimit implements ActionLimit
{
    public function __construct(private AgentAccessReader $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keep(string $actorId, array $offers): array
    {
        $access = $this->profiles->accessOf($actorId);
        $reading = $access->grantsOfEach(ReadActionsGrant::KEY);

        $limited = $offers;

        foreach ($access->grantsOfEach(ActionApprovalGrant::KEY) as $position => $asking) {
            $kept = array_filter($limited, self::isNamed(?, [...$asking, ...$reading[$position]]));
            $limited = array_values(array_map(self::asNamed(?, $asking), $kept));
        }

        return $limited;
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
     * The action, which waits for approval when its name is among those that need approval.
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
