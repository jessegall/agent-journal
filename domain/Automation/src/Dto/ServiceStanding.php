<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Domain\Automation\Enums\ServiceState;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * An integration an automation can use, and how far it is from being used in the record it stands in.
 */
final class ServiceStanding extends JournalDto
{
    /**
     * @param  Option<string>  $reference  the record that stands for the integration, as text; none until it is connected
     * @param  string  $name
     * @param  Icon  $icon
     * @param  ServiceState  $state
     * @param  bool  $hasChanges  whether one of its actions does more than read
     * @param  int  $version  the version of what it offers now
     * @param  string  $ownerActorId  the one who manages it
     * @param  string  $href  where its owner signs in and manages it
     * @param  Option<PageActionData>  $action  what its owner can do about its state, such as Sign in
     * @param  Option<string>  $image  the address of the icon of the service
     */
    public function __construct(
        public readonly Option $reference,
        public readonly string $name,
        public readonly Icon $icon,
        public readonly ServiceState $state,
        public readonly bool $hasChanges,
        public readonly int $version,
        #[Ulid]
        public readonly string $ownerActorId,
        public readonly string $href,
        public readonly Option $action = new None(),
        public readonly Option $image = new None(),
    ) {}
}
