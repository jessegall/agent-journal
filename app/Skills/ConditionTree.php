<?php

declare(strict_types=1);

namespace App\Skills;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Access\StoredPolicyGrant;
use App\Agents\Enums\AccessType;
use App\Drivers\DriverKey;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;
use App\Shell\Attributes\DecodesAnyJson;
use App\Skills\Conditions\AllSkillCondition;
use App\Skills\Conditions\AnySkillCondition;
use App\Skills\Conditions\EveryoneSkillCondition;
use App\Skills\Conditions\NamedSkillCondition;
use App\Skills\Conditions\NegatedSkillCondition;
use App\Skills\Conditions\RegisteredCondition;
use App\Skills\Conditions\SkillDriverCondition;
use App\Skills\Conditions\SkillEnvironmentCondition;
use App\Skills\Conditions\SkillGrantCondition;
use App\Skills\Conditions\SkillProfileBaseCondition;
use App\Skills\Conditions\SkillProfileCondition;
use App\Skills\Conditions\SkillProviderCondition;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Data\ProviderKey;
use App\Skills\Dtos\AccessRequirement;
use App\Skills\Dtos\ConditionNode;
use App\Skills\Exceptions\SkillConditionInvalid;
use App\Support\Reads\ReadOnlyRange;
use App\Support\Text\StableKey;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use JsonException;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use ValueError;

/**
 * Reads a condition from the JSON wire format into typed conditions, and checks a condition built in PHP by reading
 * what it writes, so both pass one validator. Limits are checked first, then every field; anything unknown or out of
 * shape refuses the whole tree before it is evaluated. A named condition is bound to its registered evaluator.
 */
final readonly class ConditionTree
{
    public const int MOST_DEPTH = 16;

    public const int MOST_NODES = 256;

    public const int MOST_PARAMETER_BYTES = 32_768;

    private const string NAMED_KEY = '/^[a-z0-9]+(-[a-z0-9]+)*\.[a-z0-9]+(-[a-z0-9]+)*$/D';

    public function __construct(
        private ConditionRegistry $registry,
        private Container $container,
        private ReadOnlyRange $range,
        private ExceptionHandler $failures,
        private PolicyCatalogue $policies,
    ) {}

    /**
     * The condition its wire JSON names. The tree is checked node by node against its depth, size and parameter limits
     * before any node is read, and each condition's parameters are that registered condition's own, so no Data class
     * holds it.
     *
     * @throws SkillConditionInvalid
     */
    #[DecodesAnyJson]
    public function fromJson(string $json): SkillCondition
    {
        try {
            $wire = json_decode($json, true, self::MOST_DEPTH * 2 + 4, JSON_THROW_ON_ERROR);
        } catch (JsonException $failure) {
            throw SkillConditionInvalid::notJson($failure);
        }

        return $this->hydrate($wire);
    }

    /**
     * @throws SkillConditionInvalid
     */
    public function hydrate(mixed $wire): SkillCondition
    {
        $this->checkLimits($wire);

        return $this->node($wire, 'condition');
    }

    /**
     * The condition as the validator reads it back from its own wire format.
     *
     * @throws SkillConditionInvalid
     */
    public function check(SkillCondition $condition): SkillCondition
    {
        return $this->hydrate($condition->toArray());
    }

    /**
     * @throws SkillConditionInvalid
     */
    private function checkLimits(mixed $wire): void
    {
        $depth = 0;
        $nodes = 0;
        $parameterBytes = 0;

        $pending = [[
            $wire,
            1,
        ]];

        while ($pending !== []) {
            [$node, $level] = array_pop($pending);
            $depth = max($depth, $level);
            $nodes++;

            if ($depth > self::MOST_DEPTH) {
                throw SkillConditionInvalid::tooDeep(self::MOST_DEPTH);
            }

            if ($nodes > self::MOST_NODES) {
                throw SkillConditionInvalid::tooManyNodes(self::MOST_NODES);
            }

            if ($this->hasParameterField($node)) {
                $parameterBytes += strlen((string) json_encode($node['parameters']));
            }

            if ($parameterBytes > self::MOST_PARAMETER_BYTES) {
                throw SkillConditionInvalid::parametersTooLarge(self::MOST_PARAMETER_BYTES);
            }

            foreach (is_array($node) && is_array($node['children'] ?? null) ? $node['children'] : [] as $child) {
                $pending[] = [
                    $child,
                    $level + 1,
                ];
            }
        }
    }

    /**
     * @throws SkillConditionInvalid
     */
    private function node(mixed $wire, string $path): SkillCondition
    {
        $node = ConditionNode::read($wire, $path);

        return match ($node->type) {
            EveryoneSkillCondition::TYPE => $this->leaf($node, EveryoneSkillCondition::VERSION, $this->everyone(...)),
            SkillGrantCondition::TYPE => $this->keyed(
                $node,
                SkillGrantCondition::VERSION,
                fn (array $keys) => $this->grantsOf($keys, $node),
            ),
            SkillProfileCondition::TYPE => $this->keyed($node, SkillProfileCondition::VERSION, $this->profilesOf(...)),
            SkillProfileBaseCondition::TYPE => $this->keyed(
                $node,
                SkillProfileBaseCondition::VERSION,
                $this->profileBasesOf(...),
            ),
            SkillDriverCondition::TYPE => $this->keyed($node, SkillDriverCondition::VERSION, $this->driversOf(...)),
            SkillProviderCondition::TYPE => $this->keyed($node, SkillProviderCondition::VERSION, $this->providersOf(...)),
            SkillEnvironmentCondition::TYPE => $this->keyed(
                $node,
                SkillEnvironmentCondition::VERSION,
                fn (array $keys) => new SkillEnvironmentCondition($this->environmentKeys($keys, $node->path)),
            ),
            NamedSkillCondition::TYPE => $this->named($node),
            AllSkillCondition::TYPE => new AllSkillCondition($this->conditionsUnder($node, AllSkillCondition::VERSION)),
            AnySkillCondition::TYPE => new AnySkillCondition($this->conditionsUnder($node, AnySkillCondition::VERSION)),
            NegatedSkillCondition::TYPE => new NegatedSkillCondition($this->onlyChild($node)),
            default => throw SkillConditionInvalid::field($node->at('type'), "names the unknown type {$node->type}"),
        };
    }

    /**
     * @param  Closure(): SkillCondition  $make
     *
     * @throws SkillConditionInvalid
     */
    private function leaf(ConditionNode $node, int $version, Closure $make): SkillCondition
    {
        $node->assertShape($version, []);

        return $make();
    }

    /**
     * The requirement a stored key names, a policy and an access read from the policies available now; a pair no
     * available policy accepts is refused when the condition is read, before any skill is delivered.
     *
     * @throws SkillConditionInvalid
     */
    private function requirementOf(string $key, ConditionNode $node): AccessRequirement
    {
        [$policy, $access] = $this->keyPieces($key);

        $grant = StoredPolicyGrant::read($policy, $access);
        $accessType = AccessType::tryFrom($grant->access);
        $usesOldName = $grant->policy !== $policy;

        $definition = array_find(
            $this->policies->grantable(),
            fn (PolicyDefinition $definition) => ($definition->policy === $grant->policy
                || ($usesOldName && class_basename($definition->policy) === $grant->policy))
                && $accessType !== null
                && $definition->supports($accessType),
        );

        if ($this->hasUnknownAccessCondition($definition, $accessType)) {
            throw SkillConditionInvalid::field($node->at('keys'), "names no grant an available policy accepts: {$key}");
        }

        return new AccessRequirement($definition->policy, $accessType);
    }

    /**
     * @param  Closure(list<string>): SkillCondition  $make
     *
     * @throws SkillConditionInvalid
     */
    private function keyed(ConditionNode $node, int $version, Closure $make): SkillCondition
    {
        $node->assertShape($version, ['keys']);
        $keys = $node->field('keys', 'needs at least one key');

        if ($this->hasInvalidKeyList($keys)) {
            throw SkillConditionInvalid::field($node->at('keys'), 'needs at least one key');
        }

        foreach ($keys as $index => $key) {
            if (! $this->isKeyText($key)) {
                throw SkillConditionInvalid::field($node->at("keys[{$index}]"), 'is not text');
            }
        }

        if ($this->hasDuplicateKeys($keys)) {
            throw SkillConditionInvalid::field($node->at('keys'), 'names a key twice');
        }

        try {
            return $make($keys);
        } catch (InvalidArgumentException|ValueError $refusal) {
            $problem = 'holds a key that is not valid: '.$refusal->getMessage();

            throw SkillConditionInvalid::field($node->at('keys'), $problem, previous: $refusal);
        }
    }

    /**
     * A named condition: bound to its evaluator when its owner is installed, else kept as written and unavailable.
     *
     * @throws SkillConditionInvalid
     */
    private function named(ConditionNode $node): SkillCondition
    {
        $node->assertShape($node->version, ['key', 'parameters']);

        $key = $node->field('key', 'is not an owner-prefixed key such as plans.active-plan');
        $parameters = $this->parameters($node);

        if ($this->hasInvalidParameterName($key)) {
            $problem = 'is not an owner-prefixed key such as plans.active-plan';

            throw SkillConditionInvalid::field($node->at('key'), $problem);
        }

        if ($this->hasInvalidVersion($node)) {
            throw SkillConditionInvalid::field($node->at('version'), 'is below 1');
        }

        if ($this->hasInvalidParameterObject($parameters)) {
            throw SkillConditionInvalid::field($node->at('parameters'), 'is not an object');
        }

        if (! $this->registry->has($key)) {
            return new NamedSkillCondition($key, $node->version, $parameters);
        }

        $definition = $this->registry->definition($key);

        if ($this->hasDifferentDefinitionVersion($node, $definition)) {
            $problem = "is {$node->version}, but {$key} is at version {$definition->version}";

            throw SkillConditionInvalid::field($node->at('version'), $problem);
        }

        try {
            $conditionParameters = $definition->parameters::validateAndCreate($parameters);
        } catch (ValidationException|CannotCreateData $refusal) {
            $problem = 'does not fit '.$key.': '.$refusal->getMessage();

            throw SkillConditionInvalid::field($node->at('parameters'), $problem, previous: $refusal);
        }

        $evaluator = $this->container->make($definition->evaluator);

        return new RegisteredCondition(
            $key,
            $definition->version,
            $parameters,
            $conditionParameters,
            $evaluator,
            $this->range,
            $this->failures,
        );
    }

    /**
     * @return list<SkillCondition>
     *
     * @throws SkillConditionInvalid
     */
    private function children(ConditionNode $node, int $version, string $emptyProblem): array
    {
        $node->assertShape($version, ['children']);
        $children = $node->field('children', $emptyProblem);

        if ($this->hasInvalidChildList($children)) {
            throw SkillConditionInvalid::field($node->at('children'), $emptyProblem);
        }

        $indexes = array_keys($children);

        return array_map(
            fn (mixed $child, int $index) => $this->node($child, $node->at("children[{$index}]")),
            $children,
            $indexes,
        );
    }

    /**
     * @throws SkillConditionInvalid
     */
    private function onlyChild(ConditionNode $node): SkillCondition
    {
        $children = $this->children($node, NegatedSkillCondition::VERSION, 'needs exactly one condition');

        if ($this->hasUnexpectedChildCount($children)) {
            throw SkillConditionInvalid::field($node->at('children'), 'needs exactly one condition');
        }

        return $children[0];
    }

    /**
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function environmentKeys(array $keys, string $path): array
    {
        foreach ($keys as $index => $key) {
            if (! StableKey::isValid($key)) {
                throw SkillConditionInvalid::field("{$path}.keys[{$index}]", 'is not a valid environment key');
            }
        }

        return $keys;
    }

    private function parameters(ConditionNode $node): mixed
    {
        if (! $node->hasField('parameters')) {
            return [];
        }

        return $node->field('parameters', 'is not an object');
    }

    /**
     * @return non-empty-list<string>
     */
    private function keyPieces(string $key): array
    {
        if (! $this->hasNamespaceSeparator($key)) {
            return [
                $key,
                '',
            ];
        }

        return explode(':', $key, 2);
    }

    /**
     * @param  list<string>  $keys
     */
    private function grantsOf(array $keys, ConditionNode $node): SkillGrantCondition
    {
        return new SkillGrantCondition(
            array_map(fn (string $key) => $this->requirementOf($key, $node), $keys),
        );
    }

    private function baseOf(string $key): ProfileBase
    {
        $profileKey = StartProfileKey::fromString($key);

        return ProfileBase::of($profileKey);
    }

    private function everyone(): EveryoneSkillCondition
    {
        return new EveryoneSkillCondition();
    }

    /**
     * @param  list<string>  $keys
     */
    private function profilesOf(array $keys): SkillProfileCondition
    {
        return new SkillProfileCondition(array_map(StartProfileKey::fromString(...), $keys));
    }

    /**
     * @param  list<string>  $keys
     */
    private function profileBasesOf(array $keys): SkillProfileBaseCondition
    {
        return new SkillProfileBaseCondition(array_map($this->baseOf(...), $keys));
    }

    /**
     * @param  list<string>  $keys
     */
    private function driversOf(array $keys): SkillDriverCondition
    {
        return new SkillDriverCondition(array_map(DriverKey::fromString(...), $keys));
    }

    /**
     * @param  list<string>  $keys
     */
    private function providersOf(array $keys): SkillProviderCondition
    {
        return new SkillProviderCondition(array_map(ProviderKey::fromString(...), $keys));
    }

    /**
     * @return list<SkillCondition>
     *
     * @throws SkillConditionInvalid
     */
    private function conditionsUnder(ConditionNode $node, int $version): array
    {
        return $this->children($node, $version, 'needs at least one condition');
    }

    private function hasNamespaceSeparator(string $key): bool
    {
        return str_contains($key, ':');
    }

    /** @param  array<array-key, mixed>  $children */
    private function hasUnexpectedChildCount(array $children): bool
    {
        return count($children) !== 1;
    }

    private function hasDifferentDefinitionVersion(
        \App\Skills\Dtos\ConditionNode $node,
        \App\Skills\Dtos\SkillConditionDefinition $definition,
    ): bool
    {
        return $node->version !== $definition->version;
    }

    /** @phpstan-assert-if-true =array<array-key, mixed> $node */
    private function hasParameterField(mixed $node): bool
    {
        return is_array($node) && array_key_exists('parameters', $node);
    }

    /**
     * @phpstan-assert-if-false !=null $definition
     * @phpstan-assert-if-false !=null $accessType
     */
    private function hasUnknownAccessCondition(
        \App\Access\Dtos\PolicyDefinition|null $definition = null,
        \App\Agents\Enums\AccessType|null $accessType = null,
    ): bool
    {
        return $definition === null || $accessType === null;
    }

    /** @phpstan-assert-if-false =array<array-key, mixed> $keys */
    private function hasInvalidKeyList(mixed $keys): bool
    {
        return ! is_array($keys) || ! array_is_list($keys) || $keys === [];
    }

    /** @phpstan-assert-if-true string $key */
    private function isKeyText(mixed $key): bool
    {
        return is_string($key);
    }

    /** @param  array<array-key, mixed>  $keys */
    private function hasDuplicateKeys(array $keys): bool
    {
        return count(array_unique($keys)) !== count($keys);
    }

    /** @phpstan-assert-if-false =string $key */
    private function hasInvalidParameterName(mixed $key): bool
    {
        return ! is_string($key) || preg_match(self::NAMED_KEY, $key) !== 1;
    }

    private function hasInvalidVersion(\App\Skills\Dtos\ConditionNode $node): bool
    {
        return $node->version < 1;
    }

    /** @phpstan-assert-if-false =array<array-key, mixed> $parameters */
    private function hasInvalidParameterObject(mixed $parameters): bool
    {
        return ! is_array($parameters) || array_is_list($parameters) && $parameters !== [];
    }

    /** @phpstan-assert-if-false =array<array-key, mixed> $children */
    private function hasInvalidChildList(mixed $children): bool
    {
        return ! is_array($children) || ! array_is_list($children) || $children === [];
    }
}
