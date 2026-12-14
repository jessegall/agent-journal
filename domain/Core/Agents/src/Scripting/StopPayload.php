<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\HookCall;
use App\Engine\Scripting\Attributes\Help;

/**
 * What a script reads as hook when the agent wants to stop.
 */
final class StopPayload extends JournalDto
{
    /**
     * @param  string  $event
     * @param  string  $closingWords
     * @param  bool  $isAfterRefusedStop
     * @param  list<string>  $changedFiles
     */
    public function __construct(
        #[Help('agents.scripting.stop_values.event')]
        public readonly string $event,
        #[Help('agents.scripting.stop_values.closing_words')]
        public readonly string $closingWords,
        #[Help('agents.scripting.stop_values.is_after_refused_stop')]
        public readonly bool $isAfterRefusedStop,
        #[Help('agents.scripting.stop_values.changed_files')]
        public readonly array $changedFiles,
    ) {}

    /**
     * The values of the hook call, with the files the agent's run changed; none for a test run, which has no run.
     *
     * @param  HookCall  $call
     * @param  list<string>  $changedFiles
     * @return self
     */
    public static function fromHookCall(HookCall $call, array $changedFiles = []): self
    {
        $closingWords = (string) $call->closingWords();

        return new self($call->event, $closingWords, $call->isAfterRefusedStop(), $changedFiles);
    }
}
