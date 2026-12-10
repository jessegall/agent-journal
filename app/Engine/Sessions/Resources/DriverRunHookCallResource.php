<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A hook call of a driver run as it is read back: its number in the run, its event and its payload.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DriverRunHookCallResource extends Resource
{
    private const string CLOSING_WORDS_KEY = 'last_assistant_message';

    private const string SESSION_ID_KEY = 'session_id';

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $event,
        public readonly array $payload,
    ) {}

    /**
     * The text of the call's last assistant message; none when the call carries none.
     *
     * @return Option<string>
     */
    public function closingWords(): Option
    {
        return $this->textAt(self::CLOSING_WORDS_KEY);
    }

    /**
     * The provider's own session or thread the call is in; none when the call names none.
     *
     * @return Option<string>
     */
    public function providerSessionId(): Option
    {
        return $this->textAt(self::SESSION_ID_KEY);
    }

    /**
     * The payload's text under the key; none when the key holds no text.
     *
     * @return Option<string>
     */
    private function textAt(string $key): Option
    {
        $value = $this->payload[$key] ?? null;

        return Option::fromValue($value)->filter(is_string(...));
    }
}
