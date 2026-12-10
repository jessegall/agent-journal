<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\SignInProtocol;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Accounts\Data\SignInMethodData;

/**
 * One sign-in method a driver declares here, as the add-account wizard offers it: whether the owner gives a key or
 * token, the sentence about how it is paid for or how long it lasts, and its card: title, description, the short
 * billing label and, for a key or token, where to get the secret.
 *
 * @deprecated
 */
#[TypeScript]
final class SignInMethodData extends Data
{
    public function __construct(
        public readonly SignInMethod $method,
        public readonly bool $isSecret,
        public readonly string $billingNote,
        public readonly string $title,
        public readonly string $description,
        public readonly string $billingLabel,
        public readonly string|null $secretSource = null,
    ) {}

    public static function fromProtocol(SignInProtocol $protocol): self
    {
        $card = $protocol->card();
        $method = $protocol->method();

        return SignInMethodData::from([
            'method' => $method,
            'isSecret' => $method->isSecret(),
            'billingNote' => $card->billingNote,
            'title' => $card->title,
            'description' => $card->description,
            'billingLabel' => $method->billingLabel(),
            'secretSource' => $card->secretSource,
        ]);
    }

    /**
     * What kind of account this method makes for a driver, such as Claude Code subscription.
     */
    public function accountTypeFor(string $driverName): string
    {
        return $this->method->accountTypeFor($driverName);
    }
}
