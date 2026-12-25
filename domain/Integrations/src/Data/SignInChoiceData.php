<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\SignIns\Data\SignInFieldData;
use Illuminate\Support\Arr;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * One complete way to sign in to a service: everything in it is needed together.
 */
final class SignInChoiceData extends JournalData
{
    /**
     * @param  string  $key
     * @param  list<SignInCredentialData>  $credentials
     */
    public function __construct(
        public readonly string $key,
        #[DataCollectionOf(SignInCredentialData::class)]
        public readonly array $credentials,
    ) {}

    /**
     * The way that needs all the parts.
     *
     * @param  list<SignInCredentialData>  $credentials
     * @return self
     */
    public static function of(array $credentials): self
    {
        $names = array_column($credentials, 'name');

        return self::from([
            'key' => implode(' + ', $names),
            'credentials' => $credentials,
        ]);
    }

    /**
     * The one way to sign in that needs all the parts; empty for what needs no sign-in.
     *
     * @param  list<SignInCredentialData>  $credentials
     * @return list<self>
     */
    public static function choicesOf(array $credentials): array
    {
        if ($credentials === []) {
            return [];
        }

        return [self::of($credentials)];
    }

    /**
     * Whether both sign in with the same kinds of values in the same places, whatever a spec calls them.
     */
    public function isSameWayAs(self $other): bool
    {
        return $this->positions() === $other->positions();
    }

    /**
     * The way as a user reads it.
     */
    public function label(): string
    {
        $labels = array_map(
            static fn (SignInCredentialData $credential): string => __(
                "integrations.sign_in_types.{$credential->type->value}",
            ),
            $this->credentials,
        );

        return Arr::join($labels, ', ', ' '.__('integrations.sign_in_types.and').' ');
    }

    /**
     * Every field someone fills in to sign in this way.
     *
     * @return list<SignInFieldData>
     */
    public function fields(): array
    {
        $fields = array_map(
            static fn (SignInCredentialData $credential): array => $credential->fields(),
            $this->credentials,
        );

        return array_merge(...$fields);
    }

    /**
     * Where a request carries each value of it, in one order.
     *
     * @return list<string>
     */
    private function positions(): array
    {
        $positions = array_map(
            static fn (SignInCredentialData $credential): string => $credential->position(),
            $this->credentials,
        );

        sort($positions);

        return $positions;
    }
}
