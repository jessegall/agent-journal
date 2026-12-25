<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\SignIns\Data\SignInFormData;
use App\Http\Data\PageActionData;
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
     * @param  string  $line  whose sign-in it has, or what it takes to have one
     * @param  bool  $isUsed  whether it is the one the journal uses, also while it is off
     * @param  bool  $isOpen  whether its tunnel is open or being opened
     * @param  bool  $canSignIn  whether nobody signed in, or the service refused the sign-in
     * @param  Option<PageActionData>  $use  has the journal use it; none while it cannot be
     * @param  SignInFormData  $form
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $line,
        public readonly bool $isUsed,
        public readonly bool $isOpen,
        public readonly bool $canSignIn,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $use,
        public readonly SignInFormData $form,
    ) {}
}
