<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The address other journals reach this one at, with how it is now and what can be done about it.
 */
#[TypeScript]
final class PublicAddressData extends JournalData
{
    /**
     * @param  string  $state
     * @param  StateTone  $tone
     * @param  string  $note  through what it goes, and why it does not work
     * @param  Option<string>  $since  since when it works
     * @param  Option<string>  $address
     * @param  bool  $isWorking
     * @param  bool  $needsSignIn  whether its service has to be signed in to again
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $state,
        public readonly StateTone $tone,
        public readonly string $note,
        public readonly Option $since,
        public readonly Option $address,
        public readonly bool $isWorking,
        public readonly bool $needsSignIn,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
    ) {}
}
