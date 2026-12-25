<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
     * @param  Option<PageActionData>  $close  turns the tunnel off, or stops it from starting
     * @param  Option<AddressQuestionData>  $closeQuestion  what is asked before it closes; none while nothing uses it
     * @param  Option<PageActionData>  $open  turns the tunnel on, or tries it again
     */
    public function __construct(
        public readonly string $state,
        public readonly StateTone $tone,
        public readonly string $note,
        public readonly Option $since,
        public readonly Option $address,
        public readonly bool $isWorking,
        public readonly bool $needsSignIn,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $close,
        #[WithCastAndTransformer(OptionCast::class, AddressQuestionData::class)]
        public readonly Option $closeQuestion,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $open,
    ) {}
}
