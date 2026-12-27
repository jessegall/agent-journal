<?php

declare(strict_types=1);

namespace App\Engine\Shell\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Illuminate\Database\Eloquent\Builder;

/**
 * The ways a tool call names a process: by its id, or by its number in an argument or in a text.
 */
final readonly class ProcessMentions
{
    /**
     * @param  string  $processId
     * @param  Option<int>  $number
     */
    public function __construct(
        private string $processId,
        private Option $number = new None(),
    ) {}

    /**
     * Limits the query to the tool calls that name the process.
     *
     * @param  Builder<DriverRunHookCall>  $calls
     */
    public function limit(Builder $calls): void
    {
        $calls->mentioning($this->processId);

        foreach ($this->number as $number) {
            $argument = "^(process[:[:space:]]+)?#?0*{$number}$";
            $mention = "\\mprocess[[:space:]:]+#?0*{$number}\\M";

            $calls->orWhereRaw("payload->'tool_input'->>'process' ~* ?", [$argument]);
            $calls->orWhereRaw('payload::text ~* ?', [$mention]);
        }
    }
}
