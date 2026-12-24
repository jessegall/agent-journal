<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Contracts\ActionOfferSource;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Models\DescribedService;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * The actions the profile of an agent allows, in the version it allowed.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileActionOffers implements ActionOfferSource
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offersTo(string $actorId, TurnChats $chats): array
    {
        $offers = [];

        foreach ($this->profiles->findFirst(ProfileFilters::forAgent($actorId)) as $profile) {
            $approved = $profile->grantedValues(ActionApprovalGrant::KEY, OfferedActionReader::TOOL);
            $read = $profile->grantedValues(ReadActionsGrant::KEY, OfferedActionReader::TOOL);

            foreach (array_unique([...$approved, ...$read]) as $text) {
                $offers = [...$offers, ...$this->offerOf($text, in_array($text, $approved, true))];
            }
        }

        return $offers;
    }

    /**
     * The action the name leads to; none when its service is gone or it changed since. One that does more than read is
     * always allowed by its owner first.
     *
     * @param  string  $text
     * @param  bool  $needsApproval
     * @return Option<OfferedAction>
     */
    private function offerOf(string $text, bool $needsApproval): Option
    {
        foreach (ActionReference::read($text) as $reference) {
            $service = DescribedService::query()->forAccount($reference->accountId)->option();

            return $service->flatMap(
                static fn (DescribedService $found): Option => $found->offer($reference, $needsApproval),
            );
        }

        return new None();
    }
}
