<?php

declare(strict_types=1);

namespace App\Engine\Shell\Support;

use App\Engine\Drivers\HookCall;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Enums\HookType;
use Carbon\CarbonInterface;

/**
 * The processes one tool request names, by their id or by their number in an argument or in a text.
 */
final readonly class ProcessMentions
{
    /**
     * The id of a record.
     */
    private const string ID = '/01[0-9a-hjkmnp-tv-z]{24}/i';

    /**
     * The argument that names a process.
     */
    private const string ARGUMENT = '/^(?:process[:\s]+)?#?0*(\d{1,18})$/i';

    /**
     * A process named by its number in a text.
     */
    private const string IN_TEXT = '/\bprocess[\s:]+#?0*(\d{1,18})\b/i';

    /**
     * @param  CarbonInterface  $at  when the request came
     * @param  list<string>  $ids
     * @param  list<int>  $numbers
     */
    private function __construct(
        public CarbonInterface $at,
        public array $ids,
        public array $numbers,
    ) {}

    /**
     * The processes each tool request among the calls names, without the calls that name none.
     *
     * @param  list<HookCall>  $calls
     * @return list<self>
     */
    public static function ofCalls(array $calls): array
    {
        $requests = array_filter($calls, static fn (HookCall $call): bool => $call->isOf(HookType::ToolRequested));
        $mentions = array_map(self::of(...), array_values($requests));

        return array_values(array_filter($mentions, static fn (self $mention): bool => ! $mention->isEmpty()));
    }

    /**
     * Whether the request names the process.
     */
    public function names(Process $process): bool
    {
        if (in_array($process->id, $this->ids, true)) {
            return true;
        }

        return $process->number
            ->filter(fn (int $number): bool => in_array($number, $this->numbers, true))
            ->isDefined();
    }

    /**
     * What the request names, read from its whole payload.
     */
    private static function of(HookCall $call): self
    {
        $text = (string) json_encode(
            $call->payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        );

        preg_match_all(self::ID, $text, $ids);
        preg_match_all(self::IN_TEXT, $text, $numbers);

        $argument = data_get($call->payload, 'tool_input.process');

        if (is_scalar($argument) && preg_match(self::ARGUMENT, (string) $argument, $named) === 1) {
            $numbers[1][] = $named[1];
        }

        return new self(
            $call->arrivedAt(),
            array_values(array_unique(array_map(strtolower(...), $ids[0]))),
            array_values(array_unique(array_map(intval(...), $numbers[1]))),
        );
    }

    /**
     * Whether it names nothing that could be a process.
     */
    private function isEmpty(): bool
    {
        return $this->ids === [] && $this->numbers === [];
    }
}
