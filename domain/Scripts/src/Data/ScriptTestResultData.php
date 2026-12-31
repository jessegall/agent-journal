<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use Domain\Scripts\Enums\ScriptTestOutcome;

/**
 * What a script did in one case of its test, and whether that was expected: the lines it gave the agent, why it refused the hook, and the commands it
 * would run, which the test only notes.
 */
final class ScriptTestResultData extends JournalData
{
    /**
     * @param  ScriptTestCaseData  $case
     * @param  ScriptTestOutcome  $outcome
     * @param  bool  $hasPassed
     * @param  list<string>  $outputs  each line for the agent, or why the hook was refused
     * @param  list<string>  $commands  the name of each command the script would run
     * @param  list<int>  $lines  the line of each statement that gave something
     * @param  array<string, mixed>  $stores  what each store would hold after the case, by the name the script calls it
     */
    public function __construct(
        public readonly ScriptTestCaseData $case,
        public readonly ScriptTestOutcome $outcome,
        public readonly bool $hasPassed,
        public readonly array $outputs,
        public readonly array $commands,
        public readonly array $lines,
        #[KeyedByName('the name the script calls a store')]
        public readonly array $stores,
    ) {}
}
