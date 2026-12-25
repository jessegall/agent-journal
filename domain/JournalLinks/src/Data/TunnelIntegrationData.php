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
 * A service that can lead an address here, as its page among the integrations shows it: whether it is on, whose sign-in
 * it has, and signing in again or out.
 */
#[TypeScript]
final class TunnelIntegrationData extends JournalData
{
    /**
     * @param  TunnelServiceData  $service
     * @param  bool  $isOn
     * @param  PageActionData  $switch  turns it on or off
     * @param  Option<AddressQuestionData>  $offQuestion  what is asked before it is turned off
     * @param  string  $state
     * @param  StateTone  $tone
     * @param  bool  $isSignedIn
     * @param  Option<string>  $username
     * @param  Option<string>  $server
     * @param  Option<string>  $signedInAt
     * @param  Option<string>  $signedInBy
     * @param  Option<string>  $signedInFrom  where the sign-in came from; none for the form
     * @param  Option<string>  $keptUntil  until when the service keeps the account while nothing uses it
     * @param  Option<PageActionData>  $signOut
     * @param  Option<AddressQuestionData>  $signOutQuestion
     * @param  Option<string>  $signOutNote  what signing out ends, here and at the service
     * @param  string  $tunnelsHref
     */
    public function __construct(
        public readonly TunnelServiceData $service,
        public readonly bool $isOn,
        public readonly PageActionData $switch,
        #[WithCastAndTransformer(OptionCast::class, AddressQuestionData::class)]
        public readonly Option $offQuestion,
        public readonly string $state,
        public readonly StateTone $tone,
        public readonly bool $isSignedIn,
        public readonly Option $username,
        public readonly Option $server,
        public readonly Option $signedInAt,
        public readonly Option $signedInBy,
        public readonly Option $signedInFrom,
        public readonly Option $keptUntil,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $signOut,
        #[WithCastAndTransformer(OptionCast::class, AddressQuestionData::class)]
        public readonly Option $signOutQuestion,
        public readonly Option $signOutNote,
        public readonly string $tunnelsHref,
    ) {}
}
