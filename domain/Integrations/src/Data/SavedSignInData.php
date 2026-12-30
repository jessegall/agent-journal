<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Closure;
use Laravel\Mcp\Client\OAuth\TokenSet;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * Everything an imported service is signed in to with, as it is sealed: the value of each part, and what renews it when
 * the service gave it for a while only.
 */
final class SavedSignInData extends JournalData
{
    /**
     * What a value looks like: one printable line.
     */
    private const string VALUE = '/\A[\x20-\x7E]+\z/';

    /**
     * @param  array<string, string>  $values  by the name of the part; a user name and password as one, with a colon
     * @param  Option<OAuthGrantData>  $grant
     * @param  list<LinkedKeyData>  $linkedKeys  the parts that stand in a saved key of the user
     */
    public function __construct(
        #[SensitiveParameter]
        public readonly array $values,
        #[SensitiveParameter]
        #[WithCastAndTransformer(OptionCast::class, OAuthGrantData::class)]
        public readonly Option $grant,
        #[DataCollectionOf(LinkedKeyData::class)]
        public readonly array $linkedKeys = [],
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
     * Whether a request can carry the value.
     */
    public static function canSend(#[SensitiveParameter] string $value): bool
    {
        return preg_match(self::VALUE, $value) === 1;
    }

    /**
     * The sign-in with every linked key filled in, its value read by the given reading.
     *
     * @param  Closure(LinkedKeyData): string  $valueOf
     * @return self
     */
    public function filledWithLinked(Closure $valueOf): self
    {
        $values = [];

        foreach ($this->linkedKeys as $key) {
            $values[$key->credential] = $key->before.$valueOf($key);
        }

        return $this->filledWith($values);
    }

    /**
     * The sign-in with the values of the saved keys it points at, in place of what points at them.
     *
     * @param  array<string, string>  $values
     * @return self
     */
    public function filledWith(#[SensitiveParameter] array $values): self
    {
        return self::from([
            ...$this->all(),
            'values' => [...$this->values, ...$values],
            'linkedKeys' => [],
        ]);
    }

    /**
     * What stands for the saved key it points at; none when every part was typed or given by the service.
     *
     * @return Option<string>
     */
    public function keyToken(): Option
    {
        return Option::fromValue(array_first($this->linkedKeys))
            ->map(static fn (LinkedKeyData $key): string => $key->token);
    }

    /**
     * Whether the sign-in was given for a while that is over.
     */
    public function hasExpired(): bool
    {
        return $this->grant->filter(static fn (OAuthGrantData $grant): bool => $grant->hasExpired())->isDefined();
    }
}
