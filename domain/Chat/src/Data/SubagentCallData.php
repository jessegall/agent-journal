<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an opened line of a subagent's work shows of the tool it stands for.
 */
#[TypeScript]
final class SubagentCallData extends JournalData
{
    /**
     * @param  string  $key  the key of the line
     * @param  string  $input  everything the tool was given, as JSON text; empty for a command, which its line shows
     * @param  Option<string>  $output  everything it answered, as JSON text; none while it has not finished, and for a command
     * @param  Option<string>  $printed  the end of what a command printed; none for any other tool
     * @param  Option<string>  $refusal  why the journal refused it; none when it let it through
     */
    public function __construct(
        public readonly string $key,
        public readonly string $input,
        public readonly Option $output,
        public readonly Option $printed,
        public readonly Option $refusal,
    ) {}

    /**
     * The tool call with its whole input and answer.
     */
    public static function ofToolCall(DriverRunToolCall $call): self
    {
        $request = $call->request;

        return new self($request->id, $call->input, $call->output, None::create(), $request->refusal);
    }

    /**
     * The command that was run, with the end of what it printed.
     *
     * @param  DriverRunToolCall  $call
     * @param  Option<string>  $printed
     * @return self
     */
    public static function ofCommand(DriverRunToolCall $call, Option $printed): self
    {
        return new self($call->request->id, '{}', None::create(), $printed, $call->request->refusal);
    }
}
