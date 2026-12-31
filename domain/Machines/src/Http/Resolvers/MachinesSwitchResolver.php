<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use App\Http\Data\DomainSwitchData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\DomainSwitchReader;
use Domain\Machines\MachinesDomain;
use Override;

/**
 * The switch of Machines; none for a user who may not switch a domain.
 *
 * @implements PageResolver<Option<DomainSwitchData>>
 */
final readonly class MachinesSwitchResolver implements PageResolver
{
    public function __construct(
        private CurrentActor $current,
        private JournalOwners $owners,
        private DomainSwitchReader $switches,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): Option
    {
        $isOwner = $this->owners->includes($this->current->actor());

        return Option::when($isOwner, fn (): DomainSwitchData => $this->switches->of(new MachinesDomain()));
    }
}
