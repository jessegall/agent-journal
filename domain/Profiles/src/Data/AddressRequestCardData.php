<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of addresses an agent requested: the profile, the addresses, why, and the buttons that decide it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AddressRequestCardData extends RecordCardData
{
    /**
     * The component that draws the reason and the buttons under the title.
     */
    private const string BODY = 'exports/AddressRequestCardBody';

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  Option<string>  $authorActorId
     * @param  AddressRequestData  $request
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        Option $authorActorId,
        public readonly AddressRequestData $request,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Lock, $badge, $status, $href, $body, authorActorId: $authorActorId);
    }

    /**
     * The card of the request: that it waits for the viewer, or what was decided.
     */
    public static function fromRequest(AddressRequestData $request): self
    {
        $card = new self(
            __('profiles.address_request_card.label', ['profile' => $request->profileName]),
            implode(', ', $request->addresses),
            $request->badge(),
            self::cardStatusOf($request),
            route('profiles.show', $request->profileId),
            new Some($request->requesterActorId),
            $request,
        );

        return $card->withValue(self::valueOf($request))->withIconStatus($request->iconStatus());
    }

    /**
     * Whether the card still waits for a user.
     */
    private static function cardStatusOf(AddressRequestData $request): RecordCardStatus
    {
        if ($request->isWaiting()) {
            return RecordCardStatus::Waiting;
        }

        return RecordCardStatus::Ended;
    }

    /**
     * What stands at the end of the card.
     */
    private static function valueOf(AddressRequestData $request): RecordCardValueData
    {
        if ($request->isWaiting()) {
            return RecordCardValueData::waitsForViewer();
        }

        return RecordCardValueData::text($request->badge()->label);
    }
}
