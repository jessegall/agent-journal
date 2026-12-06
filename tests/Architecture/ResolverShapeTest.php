<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Attributes\Resolver as ResolverAttribute;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\ModelResolver;
use JsonException;
use Symfony\Component\Process\Process;
use Tests\Architecture\Support\ResolverShapeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * How a model resolver is injected, used and defined: a class names the shape it reads, never calls a maker, a static
 * read or a hand-written scope, and a resolver keeps no method that takes a context or names a lock. What breaks a rule
 * today is listed in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverShapeTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ResolverShapes';

    private const string BASELINE = 'tests/Architecture/Support/resolver-shape-baseline.json';

    private const array SHAPES = [RecordResolver::class, OptionResolver::class, CollectionResolver::class, PaginatorResolver::class];

    private const array READS = ['resolve', 'exists'];

    private const array CONTEXT_TYPES = ['ActorReference', 'User', 'Agent', 'Project', 'AgentSession'];

    private const array CONTEXT_NAMES = ['projectId', 'agentId', 'sessionId', 'actorId'];

    private const string LOCK_OR_PURPOSE_WORD = '/locked|forUpdate|keyShared|(?:^of|Of)(?:[A-Z]|$)/i';

    public function test_each_rule_is_found_in_the_fixture_and_a_rightly_shaped_class_passes(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);
        $rules = array_values(array_unique(array_map(self::ruleOf(...), array_keys($found))));
        sort($rules);

        $this->assertSame(range(1, 14), $rules);
        $this->assertSame([], array_filter(array_keys($found), self::isRightlyShapedFixture(...)));
    }

    public function test_only_the_findings_in_the_baseline_break_a_rule(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertSame(self::baseline(), self::findingsIn($folders));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $committed = new Process(['git', 'show', 'HEAD:'.self::BASELINE], base_path());
        $committed->run();

        if (! $committed->isSuccessful()) {
            $this->markTestSkipped('The baseline has no committed version yet.');
        }

        $before = self::decoded($committed->getOutput());
        $added = [];

        foreach (self::baseline() as $finding => $count) {
            if ($count > ($before[$finding] ?? 0)) {
                $added[] = $finding;
            }
        }

        $this->assertNoResults($added, 'A resolver shape finding was added to the baseline: follow the rule it names.');
    }

    /**
     * Every finding as "path: rule n: what", counted.
     *
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new ResolverShapeScan(), $folders) as $path => $facts) {
            foreach (self::faultsOf($facts) as $fault) {
                $key = self::relativeOf($path).': '.$fault;
                $found[$key] = ($found[$key] ?? 0) + 1;
            }
        }

        ksort($found);

        return $found;
    }

    /**
     * @param  list<array<string, mixed>>  $facts
     * @return list<string>
     */
    private static function faultsOf(array $facts): array
    {
        $faults = [];
        $typed = self::typedValuesOf($facts);

        foreach ($facts as $fact) {
            $class = (string) $fact['class'];

            if ($class === '') {
                continue;
            }

            array_push($faults, ...match ($fact['fact']) {
                'typed' => self::injectionFaults($fact),
                'call' => self::callFaults($fact, $typed),
                'static' => self::staticFaults($fact),
                'scope' => self::scopeFaults($fact),
                'method' => self::definitionFaults($fact),
                default => [],
            });
        }

        return $faults;
    }

    /**
     * The types of each value a class names, by class, method and name: this.name for a property, method.name for a
     * parameter.
     *
     * @param  list<array<string, mixed>>  $facts
     * @return array<string, list<string>>
     */
    private static function typedValuesOf(array $facts): array
    {
        $typed = [];

        foreach ($facts as $fact) {
            if ($fact['fact'] !== 'typed') {
                continue;
            }

            if ($fact['place'] !== 'parameter') {
                $typed[$fact['class'].'|this.'.$fact['name']] = $fact['types'];
            }

            if ($fact['place'] !== 'property') {
                $typed[$fact['class'].'|'.$fact['method'].'.'.$fact['name']] = $fact['types'];
            }
        }

        return $typed;
    }

    /**
     * Rules 1 to 5: where a model resolver is injected.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function injectionFaults(array $fact): array
    {
        if (self::isResolverClass($fact['class'])) {
            return [];
        }

        $resolver = self::modelResolverAmong($fact['types']);
        $attributes = $fact['attributes'];
        $name = '$'.$fact['name'];

        if ($resolver === '') {
            return in_array(Locked::class, $attributes, true) ? ["rule 5: #[Locked] on {$name}, which is no model resolver"] : [];
        }

        $short = class_basename($resolver);
        $faults = [];

        if (! $fact['isIntersection'] || array_intersect(self::SHAPES, $fact['types']) === []) {
            $faults[] = "rule 1: {$short} {$name} names no shape";
        }

        if (in_array(ResolverAttribute::class, $attributes, true)) {
            $faults[] = "rule 2: #[Resolver] on {$short} {$name}";
        }

        if (str_ends_with($fact['class'], 'Handler') && $fact['place'] !== 'promoted') {
            $faults[] = "rule 3: {$short} {$name} is no promoted constructor property";
        }

        if (str_ends_with(strtolower($fact['name']), 'resolver')) {
            $faults[] = "rule 4: {$short} {$name} ends in Resolver";
        }

        return $faults;
    }

    /**
     * Rules 6 and 9: a call on an injected resolver.
     *
     * @param  array<string, mixed>  $fact
     * @param  array<string, list<string>>  $typed
     * @return list<string>
     */
    private static function callFaults(array $fact, array $typed): array
    {
        if (self::isResolverClass($fact['class'])) {
            return [];
        }

        $value = str_starts_with($fact['name'], 'this.') ? $fact['name'] : $fact['method'].'.'.$fact['name'];
        $resolver = self::modelResolverAmong($typed[$fact['class'].'|'.$value] ?? []);

        if ($resolver === '') {
            return [];
        }

        $short = class_basename($resolver);
        $faults = [];
        $isRead = in_array($fact['called'], self::READS, true);

        if (! $isRead && ! self::isOwnNarrowing($resolver, $fact['called'], $fact['arguments'])) {
            $faults[] = "rule 6: {$short}->{$fact['called']}() is a maker";
        }

        if ($fact['isLowercased']) {
            $faults[] = "rule 9: {$short}->{$fact['called']}() reads an id the caller lowered";
        }

        return $faults;
    }

    /**
     * Rules 8 and 9: a static call on a model resolver outside resolvers.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function staticFaults(array $fact): array
    {
        $isModelResolver = self::isModelResolver($fact['target']);

        if (self::isResolverClass($fact['class']) || ! $isModelResolver) {
            return [];
        }

        $short = class_basename($fact['target']);
        $faults = ["rule 8: {$short}::{$fact['called']}()"];

        if ($fact['isLowercased']) {
            $faults[] = "rule 9: {$short}::{$fact['called']}() reads an id the caller lowered";
        }

        return $faults;
    }

    /**
     * Rules 7 and 10: a hand-written scope, or a scope left out.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function scopeFaults(array $fact): array
    {
        if ($fact['called'] === 'withoutScope') {
            return ['rule 10: withoutScope()'];
        }

        return self::isResolverClass($fact['class']) ? [] : ['rule 7: withScope()'];
    }

    /**
     * Rules 11 to 14: a public method a model resolver declares.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function definitionFaults(array $fact): array
    {
        if (! self::isModelResolver($fact['class']) || ! $fact['isPublic']) {
            return [];
        }

        $name = $fact['name'];
        $faults = [];

        if (array_filter($fact['parameters'], self::isContextParameter(...)) !== []) {
            $faults[] = "rule 11: {$name}() takes a context a scope gives";
        }

        if (! $fact['isStatic'] && $fact['parameters'] !== []) {
            $faults[] = "rule 12: narrowing {$name}() takes an argument";
        }

        if (preg_match(self::LOCK_OR_PURPOSE_WORD, $name) === 1) {
            $faults[] = "rule 13: {$name}() names a lock, a purpose or of";
        }

        if (str_starts_with($name, 'restrict')) {
            $faults[] = "rule 14: {$name}() restricts";
        }

        return $faults;
    }

    /**
     * @param  array{name: string, types: list<string>}  $parameter
     */
    private static function isContextParameter(array $parameter): bool
    {
        $shortTypes = array_map(class_basename(...), $parameter['types']);

        return in_array($parameter['name'], self::CONTEXT_NAMES, true) || array_intersect(self::CONTEXT_TYPES, $shortTypes) !== [];
    }

    /**
     * Whether a call is the resolver's own narrowing: a public instance method of its own file that takes nothing.
     */
    private static function isOwnNarrowing(string $resolver, string $called, int $arguments): bool
    {
        if ($arguments !== 0 || ! self::isModelResolver($resolver)) {
            return false;
        }

        $declaration = Reflector::of($resolver);

        if (! $declaration->hasMethod($called)) {
            return false;
        }

        $method = $declaration->method($called);
        $isOwnFile = $method->fileName()->getOrElse('') === $declaration->fileName()->getOrElse('-');

        return $isOwnFile && $method->isPublicInstance() && $method->parameters() === [];
    }

    /**
     * @param  list<string>  $types
     */
    private static function modelResolverAmong(array $types): string
    {
        foreach ($types as $type) {
            if (self::isModelResolver($type)) {
                return $type;
            }
        }

        return '';
    }

    /**
     * @phpstan-assert-if-true class-string $name
     */
    private static function isModelResolver(string $name): bool
    {
        return Reflector::exists($name) && Reflector::extendsType($name, ModelResolver::class);
    }

    private static function isResolverClass(string $class): bool
    {
        return Reflector::exists($class) && Reflector::extendsType($class, Resolver::class);
    }

    private static function ruleOf(string $finding): int
    {
        preg_match('/: rule (\d+):/', $finding, $match);

        return (int) ($match[1] ?? 0);
    }

    private static function isRightlyShapedFixture(string $finding): bool
    {
        return str_contains($finding, '/RightlyShaped');
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }

    /**
     * @return array<string, int>
     */
    private static function baseline(): array
    {
        return self::decoded((string) file_get_contents(base_path(self::BASELINE)));
    }

    /**
     * @return array<string, int>
     */
    private static function decoded(string $json): array
    {
        try {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}
