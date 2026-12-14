<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Scripting\RegisteredScope;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\Scripting\ScriptRegistry;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Data\ScriptTestCaseData;
use Domain\Scripts\Data\ScriptTestResultData;
use Domain\Scripts\Dtos\ActorPayload;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Domain\Scripts\Runs\StoreClear;
use Domain\Scripts\Runs\StoreWrite;
use PhpOption\None;
use PhpOption\Option;

/**
 * Runs a script on the cases of a test. The script runs as it does for an agent, but nothing it gives is carried out.
 */
final readonly class ScriptTester
{
    /**
     * The key of the scope a test runs a script in.
     */
    private const string AGENT_SCOPE = 'Agent';

    /**
     * The id of the agent a test runs a script as, which no actor has.
     */
    private const string TEST_AGENT_ID = 'test';

    public function __construct(private ScriptRunner $runner, private ScriptRegistry $registry) {}

    /**
     * What the script did in each case, in their order.
     *
     * @param  CompiledScriptData  $script
     * @param  list<ScriptTestCaseData>  $cases
     * @return list<ScriptTestResultData>
     */
    public function resultsOf(CompiledScriptData $script, array $cases): array
    {
        return array_map(
            fn (ScriptTestCaseData $case): ScriptTestResultData => $this->resultOf($script, $case),
            $cases,
        );
    }

    /**
     * What the script did in the case.
     */
    private function resultOf(CompiledScriptData $script, ScriptTestCaseData $case): ScriptTestResultData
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
     * @param  CompiledScriptData  $script
     * @param  ScriptTestCaseData  $case
     * @return list<array{line: int, value: ContextLine|StateResponse|Command}>
     */
    private function givenIn(CompiledScriptData $script, ScriptTestCaseData $case): array
    {
        $given = [];

        foreach ($case->hookType() as $hookType) {
            foreach ($this->registry->triggersFor($hookType) as $trigger) {
                $given = [
                    ...$given,
                    ...$this->givenFor($script, $trigger, $case),
                ];
            }
        }

        return $given;
    }

    /**
     * Everything the script gives for the case's hook call with the values of the trigger.
     *
     * @param  CompiledScriptData  $script
     * @param  RegisteredTrigger  $trigger
     * @param  ScriptTestCaseData  $case
     * @return list<array{line: int, value: ContextLine|StateResponse|Command}>
     */
    private function givenFor(CompiledScriptData $script, RegisteredTrigger $trigger, ScriptTestCaseData $case): array
    {
        $values = $trigger->trigger->values()::from($case->hookCall());
        $blocks = $script->blocksOf($trigger->name());

        $objects = [
            'hook' => $values,
            'actor' => $this->testAgent(),
        ];

        $given = [];

        $names = ScriptNameResolver::ofRegistry($this->registry);
        $results = $this->runner->run($blocks, $names, $objects, None::create(), ScriptDelivery::inReply(), []);

        foreach ($results as $line => $value) {
            $isStoreChange = $value instanceof StoreWrite || $value instanceof StoreClear;

            if ($isStoreChange) {
                continue;
            }

            $given[] = [
                'line' => $line,
                'value' => $value,
            ];
        }

        return $given;
    }

    /**
     * The agent a test runs a script as, of the scope that names agents.
     */
    private function testAgent(): ActorPayload
    {
        $scope = array_find($this->registry->scopes(), static fn (RegisteredScope $found): bool => $found->key() === self::AGENT_SCOPE);
        $type = Option::fromValue($scope)->map(static fn (RegisteredScope $found): string => $found->name())->getOrElse(self::AGENT_SCOPE);

        return ActorPayload::from([
            'id' => self::TEST_AGENT_ID,
            'name' => __('scripts.language.script_tester.test_agent'),
            'type' => $type,
        ]);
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
