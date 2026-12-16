<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a provider's login needs the user to do: open its address, and for a device login enter its code there.
 */
#[TypeScript]
final class LoginChallengeData extends JournalData
{
    /**
     * @param  string  $url
     * @param  Option<string>  $code  the code to enter at the address; none for a login that gives a code back instead
     */
    public function __construct(
        public readonly string $url,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $code,
    ) {}
}
