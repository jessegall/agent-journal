<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Data\SealedMarkData;
use Domain\Chat\Dto\MarkBinding;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use JsonException;
use Spatie\LaravelData\Exceptions\CannotCreateData;

/**
 * Seals the private content of a chat mark with the app's authenticated encryption, bound to its mark, and opens it
 * again only for a mark with the same binding.
 */
final readonly class MarkSeal
{
    public function __construct(private Encrypter $encrypter) {}

    /**
     * The content sealed for the binding.
     *
     * @param  MarkBinding  $binding
     * @param  array<string, mixed>  $payload
     * @return string
     */
    public function sealed(MarkBinding $binding, array $payload): string
    {
        $mark = SealedMarkData::from([
            'binding' => $binding->toList(),
            'payload' => $payload,
        ]);

        return $this->encrypter->encryptString($mark->toJson(JSON_THROW_ON_ERROR));
    }

    /**
     * The content sealed for the binding; none for content that cannot be read or was sealed for another mark.
     *
     * @param  string  $sealed
     * @param  MarkBinding  $binding
     * @return Option<array<string, mixed>>
     */
    public function opened(string $sealed, MarkBinding $binding): Option
    {
        return $this->markIn($sealed)
            ->filter(static fn (SealedMarkData $mark): bool => $mark->isFor($binding))
            ->map(static fn (SealedMarkData $mark): array => $mark->payload);
    }

    /**
     * The mark the sealed text holds; none for text that is damaged, forged or sealed with another key.
     *
     * @param  string  $sealed
     * @return Option<SealedMarkData>
     */
    private function markIn(string $sealed): Option
    {
        try {
            $mark = SealedMarkData::from(
                json_decode($this->encrypter->decryptString($sealed), true, flags: JSON_THROW_ON_ERROR),
            );
        } catch (DecryptException|JsonException|CannotCreateData) {
            return None::create();
        }

        return new Some($mark);
    }
}
