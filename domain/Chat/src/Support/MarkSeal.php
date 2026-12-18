<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\DecodesAnyJson;
use Domain\Chat\Dto\MarkBinding;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use JsonException;

/**
 * Seals the private content of a chat mark with the app's authenticated encryption, bound to its mark, and opens it
 * again only for a mark with the same binding.
 */
final readonly class MarkSeal
{
    /**
     * The binding.
     */
    private const string BINDING = 'binding';

    /**
     * The payload.
     */
    private const string PAYLOAD = 'payload';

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
        $message = [
            self::BINDING => $binding->toList(),
            self::PAYLOAD => $payload,
        ];

        return $this->encrypter->encryptString(json_encode($message, JSON_THROW_ON_ERROR));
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
        $bound = $binding->toList();

        $message = $this->messageIn($sealed)->filter(
            static fn (array $found): bool => ($found[self::BINDING] ?? null) === $bound,
        );

        return $message->flatMap(self::payloadIn(...));
    }

    /**
     * The message the sealed text holds; none for text that is damaged, forged or sealed with another key.
     *
     * @param  string  $sealed
     * @return Option<array<string, mixed>>
     */
    #[DecodesAnyJson]
    private function messageIn(string $sealed): Option
    {
        try {
            $message = json_decode($this->encrypter->decryptString($sealed), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return None::create();
        }

        return Option::fromValue($message)->filter(is_array(...));
    }

    /**
     * The content of the envelope; none when it holds none.
     *
     * @param  array<string, mixed>  $message
     * @return Option<array<string, mixed>>
     */
    private static function payloadIn(array $message): Option
    {
        $payload = $message[self::PAYLOAD] ?? null;

        if (! is_array($payload)) {
            return None::create();
        }

        /**
         * @var array<string, mixed> $payload a JSON object, decoded with its keys
         */
        return new Some($payload);
    }
}
