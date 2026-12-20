<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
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
     * The way as a user reads it.
     */
    public function label(): string
    {
        $labels = array_map(
            static fn (SignInCredentialData $credential): string => __("integrations.sign_in_types.{$credential->type->value}"),
            $this->credentials,
        );

        return Arr::join($labels, ', ', ' '.__('integrations.sign_in_types.and').' ');
    }
}
