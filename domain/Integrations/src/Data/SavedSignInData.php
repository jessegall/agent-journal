<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Laravel\Mcp\Client\OAuth\TokenSet;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * Everything an imported service is signed in to with, as it is sealed: the value of each part, and what renews it when
 * the service gave it for a while only.
 */
final class SavedSignInData extends JournalData
{
    /**
     * @param  array<string, string>  $values  by the name of the part; a user name and password as one, with a colon
     * @param  Option<OAuthGrantData>  $grant
     */
    public function __construct(
        #[SensitiveParameter]
        public readonly array $values,
        #[SensitiveParameter]
        #[WithCastAndTransformer(OptionCast::class, OAuthGrantData::class)]
        public readonly Option $grant,
    ) {}

    /**
     * The tokens a server gave, as they are kept under the name.
     */
    public static function ofTokens(string $name, TokenSet $tokens): self
    {
        return self::from([
            'values' => [$name => $tokens->accessToken],
            'grant' => OAuthGrantData::from($tokens),
        ]);
    }

    /**
     * Whether the sign-in was given for a while that is over.
     */
    public function hasExpired(): bool
    {
        return $this->grant->filter(static fn (OAuthGrantData $grant): bool => $grant->hasExpired())->isDefined();
    }
}
