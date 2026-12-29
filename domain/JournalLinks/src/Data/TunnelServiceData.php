<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\SignIns\Data\SignInFormData;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A service that can lead an address to this journal: whose sign-in it has, whether it is the one in use, and its form.
 */
#[TypeScript]
final class TunnelServiceData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  Icon  $icon
     * @param  string  $line  whose sign-in it has, or what it takes to have one
     * @param  bool  $isUsed  whether it is the one the journal uses, also while it is off
     * @param  bool  $isOpen  whether its tunnel is open or being opened
     * @param  bool  $canSignIn  whether nobody signed in, or the service refused the sign-in
     * @param  Option<string>  $state  how it stands, for one somebody signed in to
     * @param  Option<PageActionData>  $use  has the journal use it; none while it cannot be
     * @param  Option<AddressQuestionData>  $useQuestion  what is asked before the journal leaves another service for it
     * @param  Option<string>  $opens  what else opens when the journal takes it
     * @param  Option<string>  $caution  what to know about its address
     * @param  SignInFormData  $form
     * @param  array<string, string>  $signedInAs  what was filled in for the sign-in it has, by the name of the field
     * @param  list<FoundSignInData>  $found  the sign-ins on the machine of the user that can be taken over
     * @param  Option<MachineLineData>  $machineLine  the line that takes one over; none while it is not waited for
     * @param  Option<string>  $signedInAt
     * @param  Option<AddressQuestionData>  $question  what is asked before the journal goes to it, or before another
     *                                                 account signs in to the one in use
     * @param  Option<string>  $warning  what another account ends, for a sign-in that does not say whose it is
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly Icon $icon,
        public readonly string $line,
        public readonly bool $isUsed,
        public readonly bool $isOpen,
        public readonly bool $canSignIn,
        public readonly Option $state,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $use,
        #[WithCastAndTransformer(OptionCast::class, AddressQuestionData::class)]
        public readonly Option $useQuestion,
        public readonly Option $opens,
        public readonly Option $caution,
        public readonly SignInFormData $form,
        public readonly array $signedInAs,
        #[DataCollectionOf(FoundSignInData::class)]
        public readonly array $found,
        #[WithCastAndTransformer(OptionCast::class, MachineLineData::class)]
        public readonly Option $machineLine,
        public readonly Option $signedInAt,
        #[WithCastAndTransformer(OptionCast::class, AddressQuestionData::class)]
        public readonly Option $question,
        public readonly Option $warning,
    ) {}
}
