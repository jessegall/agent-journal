<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Data\ScriptTestCaseData;
use Domain\Scripts\Data\ScriptTestResultData;
use Domain\Scripts\Dto\ActorPayload;
use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Runs\StoreClear;
use Domain\Scripts\Runs\StoreWrite;

/**
 * Runs a script on the cases of a test. The script runs as it does for an actor of the case's type, but nothing it gives
 * is carried out and no store keeps a value.
 */
final readonly class ScriptTester
{
    /**
     * The id of the actor a test runs a script as, which no actor has.
     */
    private const string TEST_ACTOR_ID = 'test';

    public function __construct(private ScriptRunner $runner, private ScriptRegistry $registry) {}

    /**
     * What the script did in each case, in their order; the stores carry what one case set over to the next, and
     * nothing is kept after the test.
     *
     * @param  CompiledScriptData  $script
     * @param  list<ScriptTestCaseData>  $cases
     * @return list<ScriptTestResultData>
     */
    public function resultsOf(CompiledScriptData $script, array $cases): array
    {
        $stores = self::startsOf($script);
        $results = [];

        foreach ($cases as $case) {
            $tried = $this->tryCase($script, $case, $stores);
            $stores = $tried->stores;

            $results[] = $tried->resultOf($case);
        }

        return $results;
    }

    /**
     * What the script did in the case, given what its stores hold.
     *
     * @param  CompiledScriptData  $script
     * @param  ScriptTestCaseData  $case
     * @param  array<string, mixed>  $stores
     * @return TriedCase
     */
    private function tryCase(CompiledScriptData $script, ScriptTestCaseData $case, array $stores): TriedCase
    {
        $tried = new TriedCase([], $stores);

        foreach ($this->triggerNamed($case->trigger) as $trigger) {
            $tried = $this->tryTrigger($script, $trigger, $case, $stores);
        }

        return $tried;
    }

    /**
     * Everything the script gives for the trigger with the case's values, and what its stores hold after it.
     *
     * @param  CompiledScriptData  $script
     * @param  RegisteredTrigger  $trigger
     * @param  ScriptTestCaseData  $case
     * @param  array<string, mixed>  $stores
     * @return TriedCase
     */
    private function tryTrigger(
        CompiledScriptData $script,
        RegisteredTrigger $trigger,
        ScriptTestCaseData $case,
        array $stores,
    ): TriedCase {
        $valuesClass = WordOf::of($trigger->trigger)->values;

        $values = $valuesClass::from([...self::emptyValuesOf($valuesClass), ...$case->values]);

        $blocks = $this->blocksFor($script, $trigger, $case->actorType);
        $starts = self::startsOf($script);
        $valuesNames = array_map(self::valuesNameOf(...), $blocks);

        $objects = [
            ...$stores,
            ...array_fill_keys($valuesNames, $values),
            'actor' => $this->testActor($case->actorType),
        ];

        $names = ScriptNameResolver::ofRegistry($this->registry);
        $results = $this->runner->run($blocks, $names, $objects, ScriptDeliveryData::inReply(), $starts);
        $given = [];

        foreach ($results as $line => $value) {
            if ($value instanceof StoreWrite) {
                $stores[$value->name] = $value->value;

                continue;
            }

            if ($value instanceof StoreClear) {
                $stores[$value->name] = $starts[$value->name] ?? null;

                continue;
            }

            $given[] = [
                'line' => $line,
                'value' => $value,
            ];
        }

        return new TriedCase($given, $stores);
    }

    /**
     * The script's blocks for the trigger that run for an actor of the type, as a real run chooses them.
     *
     * @param  CompiledScriptData  $script
     * @param  RegisteredTrigger  $trigger
     * @param  string  $actorType
     * @return list<BlockNode>
     */
    private function blocksFor(CompiledScriptData $script, RegisteredTrigger $trigger, string $actorType): array
    {
        if (! $trigger->happensFor($actorType)) {
            return [];
        }

        $blocks = array_filter($script->blocksOf($trigger->name()), $this->isInScope(?, $actorType));

        return array_values($blocks);
    }

    /**
     * Whether the block's scope holds actors of the type; a block without a scope runs for nobody.
     */
    private function isInScope(BlockNode $block, string $actorType): bool
    {
        return $block->scope
            ->flatMap($this->registry->scopeNamed(...))
            ->filter(static fn (RegisteredScope $scope): bool => $scope->holds($actorType))
            ->isDefined();
    }

    /**
     * The registered trigger of the full name; none for a name nothing registered.
     *
     * @param  string  $name
     * @return Option<RegisteredTrigger>
     */
    private function triggerNamed(string $name): Option
    {
        $trigger = array_find(
            $this->registry->triggers(),
            static fn (RegisteredTrigger $found): bool => $found->name() === $name,
        );

        return Option::fromValue($trigger);
    }

    /**
     * A value for each property of the values class, empty for its type, so a case names only the values it is about.
     *
     * @param  class-string  $valuesClass
     * @return array<string, mixed>
     */
    private static function emptyValuesOf(string $valuesClass): array
    {
        $empty = [];

        foreach (Reflector::of($valuesClass)->properties() as $property) {
            $empty[$property->name()] = self::emptyOf($property->namedType()->getOrElse('mixed'));
        }

        return $empty;
    }

    /**
     * The empty value of a type: an empty text, no, zero or an empty list; null for any other type.
     */
    private static function emptyOf(string $typeName): mixed
    {
        $empty = null;

        if (in_array($typeName, ['string', 'bool', 'int', 'float', 'array'], true)) {
            settype($empty, $typeName);
        }

        return $empty;
    }

    /**
     * The first value of each store of the script, by the name the script calls it.
     *
     * @param  CompiledScriptData  $script
     * @return array<string, mixed>
     */
    private static function startsOf(CompiledScriptData $script): array
    {
        $starts = [];

        foreach ($script->stores as $store) {
            $starts[$store->nameInScript()] = $store->startValue();
        }

        return $starts;
    }

    /**
     * The actor a test runs a script as, of the type the key names, which no actor is.
     */
    private function testActor(string $typeKey): ActorPayload
    {
        $scope = array_find(
            $this->registry->scopes(),
            static fn (RegisteredScope $found): bool => $found->key() === $typeKey,
        );

        $type = Option::fromValue($scope)
            ->map(static fn (RegisteredScope $found): string => $found->name())
            ->getOrElse($typeKey);

        return new ActorPayload(self::TEST_ACTOR_ID, __('scripts.language.script_tester.test_agent'), $type);
    }

    /**
     * The name the block gives its trigger's values.
     */
    private static function valuesNameOf(BlockNode $block): string
    {
        return $block->valuesName;
    }
}
