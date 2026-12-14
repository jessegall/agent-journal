<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Actors\Contracts\CurrentActor;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\BindingDefinition;
use Tests\Architecture\Support\BindingRuleValidator;
use Tests\Architecture\Support\PublicOwner;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Validators\Facts\NamespacesDeclared;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Judges the container bindings the code states: no interface names its implementation with #[Bind], a #[Bind] target
 * and a provider's binding implement what they are bound to and belong to its owner, and no singleton keeps a
 * per-request service alive. A closure binding is not judged; the owners come from the running application.
 *
 * @extends CodeValidator<array{namespace: string, definitions: list<BindingDefinition>}>
 */
final readonly class BindingRulesValidator extends CodeValidator
{
    /**
     * The owner of a name no area or package of the journal holds, such as a framework's.
     */
    private const string NO_OWNER = 'no owner';

    /**
     * Values of one request that Core builds by a closure on each resolution, and the contract of the request's actor,
     * whose scoped store Core's provider binds, so they are per-request wherever the provider is not judged.
     */
    private const array PER_REQUEST_VALUES = [CurrentActor::class];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'binding-rules:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/BindingRuleValidator.php'),
            base_path('tests/Architecture/Validators/Facts/NamespacesDeclared.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $definitions = BindingRuleValidator::definitionsIn($file);

        if ($definitions === []) {
            return [];
        }

        $namespace = new NamespacesDeclared()->collect($file)[0]['name'] ?? '';

        return [
            [
                'namespace' => $namespace,
                'definitions' => $definitions,
            ],
        ];
    }

    /**
     * The bindings of every file, in the order of the files' paths.
     *
     * @return list<array{namespace: string, definitions: list<BindingDefinition>}>
     */
    #[Override]
    public function validate(array $facts): array
    {
        ksort($facts);

        return array_merge([], ...array_values($facts));
    }

    /**
     * The faults of the bindings, judged against the owners the running application knows: Core and each domain.
     *
     * @param  list<array{namespace: string, definitions: list<BindingDefinition>}>  $facts
     * @param  list<PublicOwner>  $owners
     * @return list<Violation>
     */
    public static function faultsOf(array $facts, array $owners): array
    {
        $violations = [];
        $definitions = [];
        $ownerOfFile = [];

        foreach ($facts as $fact) {
            $owner = self::ownerNameOfClass($fact['namespace'].'\\File', $owners);

            foreach ($fact['definitions'] as $definition) {
                array_push($violations, ...self::violationsOf($definition, $owner, $owners));

                $definitions[] = $definition;

                $ownerOfFile[$definition->file] = $owner;
            }
        }

        foreach ($definitions as $definition) {
            if ($definition->isSingleton) {
                array_push(
                    $violations,
                    ...self::capturedScopedServices($definition, $definitions, $ownerOfFile, $owners),
                );
            }
        }

        return $violations;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Bind an interface in its area\'s service provider, to a target of the same owner that implements it.';
    }

    /**
     * @param  BindingDefinition  $definition
     * @param  string  $userOwner
     * @param  list<PublicOwner>  $owners
     * @return list<Violation>
     */
    private static function violationsOf(BindingDefinition $definition, string $userOwner, array $owners): array
    {
        if ($definition->concrete === null) {
            return [];
        }

        $abstractOwner = self::ownerNameOfClass($definition->abstract, $owners);
        $concreteOwner = self::ownerNameOfClass($definition->concrete, $owners);

        if (! str_ends_with($definition->file, 'ServiceProvider.php')
            && self::exists($definition->abstract)
            && ParsedFile::reflectionOf($definition->abstract)->isInterface()) {
            return [
                $definition->violation(
                    $userOwner,
                    $abstractOwner,
                    "an interface names no implementation; its area's service provider binds it",
                ),
            ];
        }

        $implements = ParsedFile::matchesType($definition->concrete, $definition->abstract);

        if (! self::exists($definition->abstract) || ! $implements) {
            return [
                $definition->violation($userOwner, $abstractOwner, "{$definition->concrete} does not implement it"),
            ];
        }

        if ($concreteOwner !== $userOwner) {
            return [
                $definition->violation(
                    $userOwner,
                    $concreteOwner,
                    "the target {$definition->concrete} belongs to {$concreteOwner}",
                ),
            ];
        }

        // A framework's own contract, such as Fortify's LogoutResponse, is filled by the owner that uses it.
        if ($abstractOwner !== $userOwner
            && $abstractOwner !== self::NO_OWNER
            && ! ($abstractOwner === 'Core' && self::isCoreExport($definition->abstract, $owners))) {
            return [
                $definition->violation(
                    $userOwner,
                    $abstractOwner,
                    "{$abstractOwner} owns it; only Core's public contracts are filled by another owner",
                ),
            ];
        }

        return [];
    }

    /**
     * The per-request services a singleton reaches through its constructor, following #[Bind] targets.
     *
     * @param  BindingDefinition  $singleton
     * @param  list<BindingDefinition>  $definitions
     * @param  array<string, string>  $ownerOfFile
     * @param  list<PublicOwner>  $owners
     * @return list<Violation>
     */
    private static function capturedScopedServices(
        BindingDefinition $singleton,
        array $definitions,
        array $ownerOfFile,
        array $owners,
    ): array {
        $scopedDefinitions = array_filter($definitions, fn (BindingDefinition $definition) => $definition->isScoped);

        $scoped = [
            ...self::PER_REQUEST_VALUES,
            ...array_map(fn (BindingDefinition $definition) => $definition->abstract, array_values($scopedDefinitions)),
        ];

        $class = $singleton->concrete ?? $singleton->abstract;
        $captured = self::firstScopedDependency($class, $scoped, []);

        if ($captured === null) {
            return [];
        }

        return [
            $singleton->violation(
                $ownerOfFile[$singleton->file],
                self::ownerNameOfClass($captured, $owners),
                "the singleton {$class} keeps the per-request {$captured} beyond its request",
            ),
        ];
    }

    /**
     * @param  string  $class
     * @param  list<string>  $scoped
     * @param  list<string>  $visited
     * @return string|null
     */
    private static function firstScopedDependency(string $class, array $scoped, array $visited): string|null
    {
        $isWalkable = self::exists($class) && ParsedFile::reflectionOf($class)->isClass();

        if (! $isWalkable || in_array($class, $visited, true)) {
            return null;
        }

        $constructor = ParsedFile::reflectionOf($class)->constructor();
        $parameters = $constructor->map(fn ($method) => $method->parameters())->getOrElse([]);

        foreach ($parameters as $parameter) {
            $type = $parameter->type()->filter(fn ($declared) => $declared->isNamed() && ! $declared->isBuiltin());

            if ($type->isEmpty()) {
                continue;
            }

            $dependency = $type->get()->name();
            $target = self::bindTargetOf($dependency) ?? $dependency;

            if (in_array($dependency, $scoped, true)
                || in_array($target, $scoped, true)
                || self::isScopedClass($target)) {
                return $dependency;
            }

            $found = self::firstScopedDependency($target, $scoped, [...$visited, $class]);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @param  string  $name
     * @return string|null
     */
    private static function bindTargetOf(string $name): string|null
    {
        if (! self::exists($name)) {
            return null;
        }

        return ParsedFile::reflectionOf($name)->findAttribute(Bind::class)
            ->map(fn (Bind $bind) => $bind->concrete)
            ->getOrElse(null);
    }

    /**
     * @param  string  $name
     * @return bool
     */
    private static function isScopedClass(string $name): bool
    {
        return self::exists($name) && ParsedFile::reflectionOf($name)->hasAttribute(Scoped::class);
    }

    /**
     * @param  string  $name
     * @param  list<PublicOwner>  $owners
     * @return bool
     */
    private static function isCoreExport(string $name, array $owners): bool
    {
        return array_any($owners, fn (PublicOwner $owner) => $owner->isCore() && $owner->ownsName($name));
    }

    /**
     * @param  string  $name
     * @param  list<PublicOwner>  $owners
     * @return string
     */
    private static function ownerNameOfClass(string $name, array $owners): string
    {
        return array_find($owners, fn (PublicOwner $owner) => $owner->ownsName($name))->name ?? self::NO_OWNER;
    }

    /**
     * Whether the name is a class or an interface that can be loaded.
     *
     * @param  string  $name
     *
     * @phpstan-assert-if-true class-string $name
     *
     * @return bool
     */
    private static function exists(string $name): bool
    {
        return ParsedFile::isLoadable($name) && ! ParsedFile::reflectionOf($name)->isTrait();
    }

    // ----------[ Tests ]----------

    /**
     * The bindings the code states are sound, Core's parser comes from Processes, and only the authentication sites
     * set who acts in a request. Closures in providers are not judged.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            use RefreshHookDatabase;

            public function test_the_project_binds_each_interface_in_its_own_area(): void
            {
                $owners = [
                    PublicOwner::core(),
                    ...array_map(self::domainOwnerOf(...), DomainFileReader::domainCode()),
                ];

                $folders = [
                    base_path('app'),
                    ...DomainFileReader::domainCode(),
                ];

                $validator = new BindingRulesValidator();

                $violations = BindingRulesValidator::faultsOf(
                    $validator->validate(CodeValidatorRegistry::findingsInFolders(BindingRulesValidator::class, $folders)),
                    $owners,
                );

                $found = array_map(self::lineOf(...), $violations);

                $this->assertSame([], $found);
            }

            /**
             * The owner a domain's code folder stands for, named after its domain.
             */
            private static function domainOwnerOf(string $code): PublicOwner
            {
                $name = basename(dirname($code));

                return new PublicOwner($name, "Domain\\{$name}");
            }

            /**
             * One violation as the place it stands and what it names.
             */
            private static function lineOf(Violation $violation): string
            {
                return "{$violation->file}:{$violation->line} {$violation->subject}";
            }

            public function test_a_bound_interface_a_wrong_target_a_foreign_contract_and_an_actor_keeping_singleton_fail(): void
            {
                $fixtures = base_path('tests/Fixtures/Bindings');

                $owners = [
                    PublicOwner::core(),
                    new PublicOwner('Plans', 'Tests\Fixtures\Bindings\Plans'),
                    new PublicOwner('Tasks', 'Tests\Fixtures\Bindings\Tasks'),
                ];

                $validator = new BindingRulesValidator();

                $violations = BindingRulesValidator::faultsOf(
                    $validator->validate(CodeValidatorRegistry::findingsInFolders(BindingRulesValidator::class, [$fixtures])),
                    $owners,
                );

                $actual = array_map(
                    fn (Violation $violation) => [
                        basename($violation->file),
                        $violation->line,
                        $violation->subject,
                    ],
                    $violations,
                );

                $this->assertSame([
                    [
                        'PlanResolver.php',
                        10,
                        'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanResolver',
                    ],
                    [
                        'PlansServiceProvider.php',
                        18,
                        'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanResolver',
                    ],
                    [
                        'PlansServiceProvider.php',
                        19,
                        'Tests\\Fixtures\\Bindings\\Tasks\\Contracts\\TaskResolver',
                    ],
                    [
                        'PlansServiceProvider.php',
                        20,
                        'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanCounter',
                    ],
                    [
                        'PlanCount.php',
                        11,
                        'Tests\\Fixtures\\Bindings\\Plans\\PlanCount',
                    ],
                ], $actual);
            }
        };
    }
}
