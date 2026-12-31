<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Attributes\KeyedByName;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Data\ScriptTestCaseData;
use Domain\Scripts\Data\ScriptTestResultData;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Domain\Scripts\Jobs\RunScriptDispatch;
use Illuminate\Support\Arr;

/**
 * What a script gave in one case of a test, each with the line of the statement that gave it, and what its stores hold
 * after the case.
 */
final readonly class TriedCase
{
    /**
     * @param  list<array{line: int, value: mixed}>  $given
     * @param  array<string, mixed>  $stores
     */
    public function __construct(
        public array $given,
        #[KeyedByName('the name the script calls a store')]
        public array $stores,
    ) {}

    /**
     * The case's result: the outcome, whether it meets the case, the lines and commands, and the stores.
     */
    public function resultOf(ScriptTestCaseData $case): ScriptTestResultData
    {
        $values = array_column($this->given, 'value');
        $commands = array_map(self::commandOf(...), self::ofType(RunScriptDispatch::class, $values));
        $responses = self::ofType(StateResponse::class, $values);
        $refusals = array_merge(...array_map(self::reasonsOf(...), $responses));
        $lines = array_column(self::ofType(ContextLine::class, $values), 'text');

        $outputs = [...$lines, ...$refusals];

        $outcome = $this->outcomeOf($responses);

        return ScriptTestResultData::from([
            'case' => $case,
            'outcome' => $outcome,
            'hasPassed' => $case->isMetBy($outcome, [...$outputs, ...$commands, ...self::commandTextsIn($values)]),
            'outputs' => $outputs,
            'commands' => $commands,
            'lines' => array_column($this->given, 'line'),
            'stores' => $this->stores,
        ]);
    }

    /**
     * What the script did as a whole: a refusal outweighs the rest.
     *
     * @param  list<StateResponse>  $refusals
     * @return ScriptTestOutcome
     */
    private function outcomeOf(array $refusals): ScriptTestOutcome
    {
        if ($refusals !== []) {
            return ScriptTestOutcome::Refusal;
        }

        if ($this->given !== []) {
            return ScriptTestOutcome::Output;
        }

        return ScriptTestOutcome::Nothing;
    }

    /**
     * The words a refusal gives the agent, as a list of none or one.
     *
     * @param  StateResponse  $refusal
     * @return list<string>
     */
    private static function reasonsOf(StateResponse $refusal): array
    {
        return iterator_to_array($refusal->reason, false);
    }

    /**
     * The values of one type, in their order.
     *
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @param  list<mixed>  $values
     * @return list<T>
     */
    private static function ofType(string $type, array $values): array
    {
        return array_values(array_filter($values, static fn (mixed $value): bool => $value instanceof $type));
    }

    /**
     * The texts among the values the commands are given.
     *
     * @param  list<mixed>  $values
     * @return list<string>
     */
    private static function commandTextsIn(array $values): array
    {
        $commandValues = array_column(self::ofType(RunScriptDispatch::class, $values), 'values');
        $given = Arr::flatten(array_map(get_object_vars(...), $commandValues));

        return array_values(array_filter($given, is_string(...)));
    }

    /**
     * The name a script gives the command it dispatched, such as CreateMessage.
     */
    private static function commandOf(RunScriptDispatch $dispatch): string
    {
        return WordOf::of($dispatch->command)->key;
    }
}
