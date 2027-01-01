<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the dialog needs to make and end the guest links of a chat.
 */
#[TypeScript]
final class GuestShareData extends JournalData
{
    /**
     * @param  string  $createHref
     * @param  list<GuestRowData>  $guests
     * @param  int  $places  how many links the chat holds at once
     * @param  bool  $isTunnel
     * @param  Option<string>  $address  none while no guest can reach the journal
     * @param  Option<string>  $agentName
     * @param  Option<string>  $setUpHref  where a tunnel is set up, for who may do so
     * @param  Option<string>  $restriction  who to ask for a tunnel
     */
    public function __construct(
        public readonly string $createHref,
        #[DataCollectionOf(GuestRowData::class)]
        public readonly array $guests,
        public readonly int $places,
        public readonly bool $isTunnel,
        public readonly Option $address = new None(),
        public readonly Option $agentName = new None(),
        public readonly Option $setUpHref = new None(),
        public readonly Option $restriction = new None(),
    ) {}
}
