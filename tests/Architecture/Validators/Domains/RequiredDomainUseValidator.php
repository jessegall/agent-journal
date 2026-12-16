<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a required domain that only extras of the requiring domain use (pages in another domain's page, listeners,
 * states, cards and tools, its API included), so it is optional. A core domain always runs, so requiring one is never
 * too much.
 *
 * @phpstan-type ClassFact array{name: string, parent: string, isDomain: bool, isRoot: bool, required: list<string>, uses: list<string>}
 *
 * @extends CodeValidator<ClassFact>
 */
final readonly class RequiredDomainUseValidator extends CodeValidator
{
    /**
     * The namespace of the domain a class is in.
     */
    private const string DOMAIN = '/^(.*?\bDomain\\\\(?:Core\\\\)?[A-Z][A-Za-z]*)(?:\\\\|$)/';

    /**
     * The folders of a domain whose classes can be left out on their own.
     */
    private const string EXTRA = '/\\\\(?:Http\\\\(?:Pages|Controllers|Requests|Resolvers|Data|Menus|Extensions)|Listeners|States|Mcp\\\\Tools|RecordCards|Jobs|Scripting)\\\\/';

    /**
     * The pages.
     */
    private const string PAGES = '\\Http\\Pages\\';

    /**
     * The core.
     */
    private const string CORE = 'Domain\\Core\\';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'required-domain-use:5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/DomainDependencyReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return self::domainFolders('src');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $isDomain = DomainDependencyReader::isDomain($class);
            $names = array_map(DomainDependencyReader::fullNameOf(...), NodeIndex::findInstanceOf($class, Name::class));

            $facts[] = [
                'name' => $class->namespacedName?->toString() ?? '',
                'parent' => $class instanceof Class_ && $class->extends !== null ? DomainDependencyReader::fullNameOf($class->extends) : '',
                'isDomain' => $isDomain,
                'isRoot' => self::isRootState($class),
                'required' => $isDomain
                    ? array_map(DomainDependencyReader::classNamedBy(...), DomainDependencyReader::requiredOf($class))
                    : [],
                'uses' => array_values(array_unique(array_filter($names, static fn (string $name): bool => self::domainOf($name) !== ''))),
            ];
        }

        return $facts;
    }

    /**
     * @param  array<string, list<ClassFact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $usesByDomain = [];
        $required = [];
        $parents = [];
        $roots = [];

        foreach (array_merge([], ...array_values($facts)) as $class) {
            $domain = self::domainOf($class['name']);

            if ($class['isDomain']) {
                $required[$domain] = $class['required'];
            } elseif ($domain !== '') {
                $usesByDomain[$domain][$class['name']] = $class['uses'];

                $roots[$class['name']] = $class['isRoot'];

                $parents[$class['name']] = $class['parent'];
            }
        }

        $findings = [];

        foreach ($required as $domain => $names) {
            foreach (array_filter($names, static fn (string $name): bool => ! str_contains($name, self::CORE)) as $name) {
                $extras = self::extrasNeeding(self::domainOf($name), $usesByDomain[$domain] ?? [], $parents, $roots);

                if ($extras !== []) {
                    $classes = implode(', ', array_map(class_basename(...), $extras));

                    $findings[] = class_basename($domain).' requires '.class_basename($name).", which only {$classes} use";
                }
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name the domain as optional in dependencies(), and mark each class that needs it with RequiresOptionalDomain.';
    }

    /**
     * The classes that need the domain, directly or through one that does, when all of them are extras; none when the domain cannot do
     * without it, or nothing uses it.
     *
     * @param  string  $domain
     * @param  array<string, list<string>>  $uses  what each class of the requiring domain uses
     * @param  array<string, string>  $parents  the class each class extends
     * @param  array<string, bool>  $roots  whether each class is a domain's root state
     * @return list<string>
     */
    private static function extrasNeeding(string $domain, array $uses, array $parents, array $roots): array
    {
        $needing = [];

        do {
            $before = count($needing);

            foreach ($uses as $class => $used) {
                $isUser = array_any($used, static fn (string $name): bool => self::domainOf($name) === $domain || isset($needing[$name]));

                if ($isUser) {
                    $needing[$class] = $class;
                }
            }
        } while (count($needing) > $before);

        $extras = self::extrasOf($domain, $uses, $parents, $roots);
        $hasMore = count($needing) < count($uses);

        if ($hasMore && array_all($needing, static fn (string $class): bool => isset($extras[$class]))) {
            return array_values($needing);
        }

        return [];
    }

    /**
     * The classes the domain could leave out on their own: those in an extra's folder, and every class only extras use.
     *
     * @param  string  $domain
     * @param  array<string, list<string>>  $uses
     * @param  array<string, string>  $parents
     * @param  array<string, bool>  $roots
     * @return array<string, true>
     */
    private static function extrasOf(string $domain, array $uses, array $parents, array $roots): array
    {
        $extras = [];

        foreach (array_keys($uses) as $class) {
            $isPageOfAnotherDomain = str_contains($class, self::PAGES) && self::domainOf($parents[$class] ?? '') !== $domain;

            if (self::regexMatch(self::EXTRA, $class) === 1 && ! $isPageOfAnotherDomain && ! ($roots[$class] ?? false)) {
                $extras[$class] = true;
            }
        }

        do {
            $before = count($extras);

            foreach (array_keys($uses) as $class) {
                $users = array_keys(array_filter($uses, static fn (array $used): bool => in_array($class, $used, true)));

                if (! isset($extras[$class]) && $users !== [] && array_all($users, static fn (string $user): bool => isset($extras[$user]))) {
                    $extras[$class] = true;
                }
            }
        } while (count($extras) > $before);

        return $extras;
    }

    /**
     * Whether the class is a domain's root state, which the domain cannot run without.
     */
    private static function isRootState(ClassLike $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $isState = $attribute->name->getLast() === 'State';
                $rootArguments = array_filter($attribute->args, self::isRootArgument(...));

                if ($isState && $rootArguments !== []) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the argument is isRoot: true.
     */
    private static function isRootArgument(Node\Arg $argument): bool
    {
        return $argument->name?->toString() === 'isRoot'
            && $argument->value instanceof Node\Expr\ConstFetch
            && $argument->value->name->toLowerString() === 'true';
    }

    /**
     * @param  string  $class
     * @return string
     */
    private static function domainOf(string $class): string
    {
        if (self::regexMatch(self::DOMAIN, $class, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a domain only a page, its controller and a state using its API use is found, one a model uses is not',
                        [
                            'tests/Fixtures/RequiredDomainUse/Domains.php',
                        ],
                        [
                            'Zebras requires StablesDomain, which only StallPage, StallController, GrazingState use',
                        ],
                    ),
                    new FixtureCase(
                        'a helper only a state uses is an extra, a root state never is',
                        [
                            'tests/Fixtures/RequiredDomainUse/HelpersAndRoots.php',
                        ],
                        [
                            'Ponies requires BarnsDomain, which only StableNotice, TrottingState use',
                        ],
                    ),
                ];
            }
        };
    }
}
