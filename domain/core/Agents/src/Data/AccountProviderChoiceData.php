<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One provider the add account dialog offers: its value, its mark and its ways to sign in.
 */
#[TypeScript]
final class AccountProviderChoiceData extends Data
{
    /**
     * @param  list<AccountSignInData>  $signIns
     */
    public function __construct(
        public readonly string $value,
        public readonly DriverMarkData $mark,
        #[DataCollectionOf(AccountSignInData::class)]
        public readonly array $signIns,
    ) {}

    /**
     * The choice of a provider, with its ways to sign in: its own login first, then its pasted secret.
     */
    public static function fromProvider(AccountProvider $provider): self
    {
        $signIns = match ($provider) {
            AccountProvider::Claude => [
                AccountSignInData::byLogin('Sign in with Claude', "Sign in on Claude's site, then paste the code it gives you."),
                AccountSignInData::bySecret('Setup token', 'Run claude setup-token on a machine where you use Claude and paste the token it prints.', 'Subscription', 'Setup token'),
            ],
            AccountProvider::Codex => [
                AccountSignInData::byLogin('Sign in with ChatGPT', "Enter a short code on OpenAI's site. The rest happens by itself."),
                AccountSignInData::bySecret('API key', 'Paste an OpenAI API key; the agent bills it per token.', 'API', 'API key'),
            ],
        };

        return new self($provider->value, $provider->mark(), $signIns);
    }
}
