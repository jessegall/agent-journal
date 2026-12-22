<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * @param  string  $input  everything the tool was given, as JSON text; empty for a command
     * @param  Option<string>  $output  everything it answered, as JSON text; none while it has not finished, and for a command
     * @param  Option<ChatTerminalLineData>  $command  the whole command with the end of what it printed; none for any other tool
     * @param  Option<string>  $refusal  why the journal refused it; none when it let it through
     */
    public function __construct(
        public readonly string $key,
        public readonly string $input,
        public readonly Option $output,
        public readonly Option $command,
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
     */
    public static function ofCommand(ChatTerminalLineData $command): self
    {
        return new self($command->key, '{}', None::create(), new Some($command), $command->refusal);
    }
}
