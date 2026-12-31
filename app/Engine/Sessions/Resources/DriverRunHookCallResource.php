<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Attributes\RawData;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A hook call of a driver run as it is read back: its number in the run, its event, its payload and the tool it is about.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DriverRunHookCallResource extends JournalResource
{
    private const string CLOSING_WORDS_KEY = 'last_assistant_message';

    private const string SESSION_ID_KEY = 'session_id';

    /**
     * The payload field that holds the text of a prompt.
     */
    private const string PROMPT_KEY = 'prompt';

    /**
     * @param  string  $id
     * @param  string  $driverRunId
     * @param  Option<string>  $driverCallId
     * @param  Option<string>  $turnId
     * @param  int  $number
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $toolName
     * @param  ToolType  $toolType
     * @param  Option<string>  $detail
     * @param  Option<string>  $refusal
     * @param  Option<HookDecision>  $decision
     * @param  Option<string>  $nativeKey
     * @param  Option<string>  $dispatchedNativeKey
     * @param  Option<DriverRunResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $driverRunId,
        public readonly Option $driverCallId,
        public readonly Option $turnId,
        public readonly int $number,
        public readonly string $event,
        #[RawData('the hook of a driver as it came in')]
        public readonly array $payload,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $toolName,
        public readonly ToolType $toolType,
        public readonly Option $detail,
        public readonly Option $refusal,
        public readonly Option $decision,
        public readonly Option $nativeKey,
        public readonly Option $dispatchedNativeKey,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $root,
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
     * The text of the prompt the call gives the agent; empty for a call that gives none.
     */
    public function promptText(): string
    {
        return trim($this->textAt(self::PROMPT_KEY)->getOrElse(''));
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
     * The call with those words for what its tool does.
     */
    public function withDetail(string $detail): self
    {
        return clone ($this, ['detail' => new Some($detail)]);
    }

    /**
     * The call without words for what its tool does.
     */
    public function withoutDetail(): self
    {
        return clone ($this, ['detail' => new None()]);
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
