<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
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
     * @param  string  $driverRunId
     * @param  int  $number
     * @param  string  $event
     * @param  array<array-key, mixed>  $payload
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  ToolType  $toolType
     * @param  Option<string>  $toolName
     * @param  Option<string>  $detail
     * @param  Option<string>  $refusal
     * @param  Option<string>  $driverCallId
     * @param  Option<HookDecision>  $decision
     * @param  Option<string>  $turnId
     * @param  Option<string>  $nativeSubagentKey
     * @param  Option<DriverRunResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $driverRunId,
        public readonly int $number,
        public readonly string $event,
        public readonly array $payload,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly ToolType $toolType,
        public readonly Option $toolName = new None(),
        public readonly Option $detail = new None(),
        public readonly Option $refusal = new None(),
        public readonly Option $driverCallId = new None(),
        public readonly Option $decision = new None(),
        public readonly Option $turnId = new None(),
        public readonly Option $nativeSubagentKey = new None(),
        public readonly Option $root = new None(),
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
