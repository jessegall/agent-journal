<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a provider's login needs the user to do: open its address, and for a device login enter its code there.
 */
#[TypeScript]
final class LoginChallengeData extends CommandData
{
    /**
     * @param  string  $url
     * @param  Option<string>  $code  the code to enter at the address; none for a login that gives a code back instead
     */
    public function __construct(
        public readonly string $url,
        public readonly Option $code,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $url
     * @param  string|Option<string>|null  $code
     * @return static
     */
    public static function new(string $url, string|Option|null $code = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
