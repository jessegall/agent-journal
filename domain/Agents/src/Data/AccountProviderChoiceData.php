<?php

declare(strict_types=1);

namespace Domain\Agents\Data;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One provider the add account dialog offers: its value, its mark, how its login is given and what to paste.
 */
#[TypeScript]
final class AccountProviderChoiceData extends Data
{
    /**
     * How each provider's login is given: the method's title, its line and the label of what is pasted.
     */
    private const array SIGN_INS = [
        'claude' => [
            'Setup token',
            'Run claude setup-token on a machine where you use Claude and paste the token it prints.',
            'Setup token',
        ],
        'codex' => [
            'API key',
            'Paste an OpenAI API key; the agent bills it per token.',
            'API key',
        ],
    ];

    public function __construct(
        public readonly string $value,
        public readonly DriverMarkData $mark,
        public readonly string $methodTitle,
        public readonly string $methodLine,
        public readonly string $secretLabel,
        public readonly string $secretHint,
    ) {}

    /**
     * The choice of a provider, with how its login is given.
     */
    public static function ofProvider(AccountProvider $provider): self
    {
        [$methodTitle, $methodLine, $secretLabel] = self::SIGN_INS[$provider->value];
        $mark = $provider->mark();

        return new self($provider->value, $mark, $methodTitle, $methodLine, $secretLabel, $methodLine);
    }
}
