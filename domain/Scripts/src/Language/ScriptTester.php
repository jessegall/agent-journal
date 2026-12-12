<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Data\ScriptTestCaseData;
use Domain\Scripts\Data\ScriptTestResultData;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Domain\Scripts\Language\Grammar\ScriptParser;

/**
 * Runs a script on the cases of a test. The script runs as it does for an agent, but nothing it gives is carried out.
 */
final readonly class ScriptTester
{
    public function __construct(private ScriptRunner $runner) {}

    /**
     * What the script did in each case, in their order.
     *
     * @param  list<ScriptTestCaseData>  $cases
     * @return list<ScriptTestResultData>
     */
    public function resultsOf(ParsedScript $script, array $cases): array
    {
        return array_map(
            fn (ScriptTestCaseData $case): ScriptTestResultData => $this->resultOf($script, $case),
            $cases,
        );
    }

    /**
     * What the script did in the case.
     */
    private function resultOf(ParsedScript $script, ScriptTestCaseData $case): ScriptTestResultData
    {
        $given = $this->givenIn($script, $case);
        $values = array_column($given, 'value');
        $commands = array_map(class_basename(...), self::ofType(Command::class, $values));
        $refusals = array_map(self::reasonOf(...), self::ofType(StateResponse::class, $values));
        $lines = array_column(self::ofType(ContextLine::class, $values), 'text');

        $outputs = [
            ...$lines,
            ...$refusals,
        ];

        $outcome = self::outcomeOf($given, $refusals);

        return ScriptTestResultData::from([
            'case' => $case,
            'outcome' => $outcome,
            'hasPassed' => $case->isMetBy($outcome, [...$outputs, ...$commands]),
            'outputs' => $outputs,
            'commands' => $commands,
            'lines' => array_column($given, 'line'),
        ]);
    }

    /**
     * Everything the script gives for the hook, with the line of the statement that gave it.
     *
     * @return list<array{line: int, value: ContextLine|StateResponse|Command}>
     */
    private function givenIn(ParsedScript $script, ScriptTestCaseData $case): array
    {
        $objects = ['hook' => HookObject::of($case->hookCall())];
        $given = [];

        foreach ([
            $case->trigger,
            ScriptParser::ANY_HOOK,
        ] as $trigger) {
            foreach ($this->runner->run($script, $trigger, $objects) as $line => $value) {
                $given[] = [
                    'line' => $line,
                    'value' => $value,
                ];
            }
        }

        return $given;
    }

    /**
     * The words a refusal gives the agent.
     */
    private static function reasonOf(StateResponse $refusal): string
    {
        return $refusal->reason->getOrElse('');
    }

    /**
     * The values of one type, in their order.
     *
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @param  list<object>  $values
     * @return list<T>
     */
    private static function ofType(string $type, array $values): array
    {
        return array_values(array_filter($values, static fn (object $value): bool => $value instanceof $type));
    }

    /**
     * What the script did as a whole: a refusal outweighs the rest.
     *
     * @param  list<mixed>  $given
     * @param  list<string>  $refusals
     * @return ScriptTestOutcome
     */
    private static function outcomeOf(array $given, array $refusals): ScriptTestOutcome
    {
        if ($refusals !== []) {
            return ScriptTestOutcome::Refusal;
        }

        if ($given !== []) {
            return ScriptTestOutcome::Output;
        }

        return ScriptTestOutcome::Nothing;
    }
}
