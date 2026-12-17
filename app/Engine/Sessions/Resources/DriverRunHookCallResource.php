<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Enums\ToolType;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A hook call of a driver run as it is read back: its number in the run, its event, its payload and the tool it is about.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DriverRunHookCallResource extends JournalResource
{
    /**
     * The closing words key.
     */
    private const string CLOSING_WORDS_KEY = 'last_assistant_message';

    /**
     * The session id key.
     */
    private const string SESSION_ID_KEY = 'session_id';

    /**
     * @param  string  $id
     * @param  int  $number
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  Option<string>  $toolName  the tool the call is about; none for a call about no tool
     * @param  ToolType  $toolType
     * @param  Option<string>  $detail
     * @param  Option<string>  $refusal  why the journal refused the call; none when it let it through
     * @param  Option<string>  $turnId  the turn of the run the call belongs to; none for a call kept before turns
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $event,
        public readonly array $payload,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $toolName,
        public readonly ToolType $toolType,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $detail,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $refusal,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $turnId,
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
     * @param  string  $key
     * @return Option<string>
     */
    private function textAt(string $key): Option
    {
        $value = $this->payload[$key] ?? null;

        return Option::fromValue($value)->filter(is_string(...));
    }
}
