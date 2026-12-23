<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\IconStatus;
use Domain\Profiles\Commands\AllowAddressRequest\AllowAddressRequestCommand;
use Domain\Profiles\Commands\DenyAddressRequest\DenyAddressRequestCommand;
use Domain\Profiles\Data\Builders\AddressRequestDataBuilder;
use Domain\Profiles\Enums\AddressRequestStatus;
use Domain\Profiles\Models\AddressRequest;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Addresses an agent requested for a profile, as one viewer sees them: which, who requested them, why, and the buttons
 * that decide it.
 */
#[Buildable]
#[TypeScript]
final class AddressRequestData extends JournalData
{
    use AddressRequestDataBuilder;

    /**
     * @param  string  $id
     * @param  string  $profileId
     * @param  string  $profileName
     * @param  string  $requesterActorId
     * @param  string  $requesterName
     * @param  list<string>  $addresses  each with its port, such as 203.0.113.7:22
     * @param  string  $reason
     * @param  AddressRequestStatus  $status
     * @param  Option<PageActionData>  $allow  none for a viewer who does not manage the profile, and once it is decided
     * @param  Option<PageActionData>  $deny  none when allow is
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        #[Hidden]
        public readonly string $profileId,
        public readonly string $profileName,
        #[Ulid]
        #[Hidden]
        public readonly string $requesterActorId,
        public readonly string $requesterName,
        public readonly array $addresses,
        public readonly string $reason,
        #[Hidden]
        public readonly AddressRequestStatus $status,
        public readonly Option $allow,
        public readonly Option $deny,
    ) {}

    /**
     * The request as the viewer sees it, with the name of the agent it is from.
     */
    public static function ofRequest(AddressRequest $request, string $requesterName, Actor $viewer): self
    {
        $isDecidable = $request->isDecidableBy($viewer);

        return self::builder()
            ->id($request->id)
            ->profileId($request->profile_id)
            ->profileName($request->profile->name)
            ->requesterActorId($request->actor_id)
            ->requesterName($requesterName)
            ->addresses($request->addressLabels())
            ->reason($request->reason)
            ->status($request->status)
            ->allow(Option::when($isDecidable, self::allowOf($request)))
            ->deny(Option::when($isDecidable, self::denyOf($request)))
            ->build();
    }

    /**
     * Whether a user still has to decide.
     */
    public function isWaiting(): bool
    {
        return $this->status->is(AddressRequestStatus::Waiting);
    }

    /**
     * The status in its words and tone.
     */
    public function badge(): ReaderStateData
    {
        return ReaderStateData::of($this->status->label(), $this->status->tone());
    }

    /**
     * The state the icon of the request shows.
     */
    public function iconStatus(): IconStatus
    {
        return $this->status->iconStatus();
    }

    /**
     * The button that opens the addresses.
     */
    private static function allowOf(AddressRequest $request): PageActionData
    {
        return PageActionData::ofCommand(
            __('profiles.address_request.allow'),
            AllowAddressRequestCommand::class,
            $request->id,
        );
    }

    /**
     * The button that keeps them closed.
     */
    private static function denyOf(AddressRequest $request): PageActionData
    {
        return PageActionData::ofCommand(
            __('profiles.address_request.deny'),
            DenyAddressRequestCommand::class,
            $request->id,
        );
    }
}
