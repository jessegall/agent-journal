<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\DomainRegistry;
use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a part of a domain that needs an optional domain and is not marked right: a mark for a domain that is not optional, a class
 * that names a marked one or a class of the optional domain without its mark, a route file that reads a marked class, and code that asks whether a domain is there.
 *
 * @phpstan-type ClassFact array{
 *     path: string,
 *     line: int,
 *     name: string,
 *     isDomain: bool,
 *     optional: list<string>,
 *     marks: list<string>,
 *     uses: array<string, int>,
 *     needs: array<string, int>,
 *     yielded: array<string, int>,
 *     reads: array<string, int>,
 *     questions: list<int>,
 * }
 *
 * @extends CodeValidator<ClassFact>
 */
final readonly class OptionalDomainValidator extends CodeValidator
{
    /**
     * The namespace of the domain a class is in.
     */
    private const string DOMAIN = '/^(.*?\bDomain\\\\(?:Core\\\\)?[A-Z][A-Za-z]*)(?:\\\\|$)/';

    /**
     * The questions.
     */
    private const array QUESTIONS = ['class_exists', 'interface_exists', 'trait_exists', 'method_exists'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'optional-domain:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/DomainDependencyReader.php')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [...self::domainFolders('src'), ...self::domainFolders('routes')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $classes = NodeIndex::findInstanceOf($file->statements, ClassLike::class);

        if ($classes === []) {
            return [self::factOf($path, null, $file->statements)];
        }

        return array_map(static fn (ClassLike $class): array => self::factOf($path, $class, [$class]), $classes);
    }

    /**
     * @param  array<string, list<ClassFact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $classes = array_merge([], ...array_values($facts));
        $marked = array_filter(array_column($classes, 'marks', 'name'));
        $optional = [];

        foreach (array_filter($classes, static fn (array $class): bool => $class['isDomain']) as $domain) {
            $optional[self::domainOf($domain['name'])] = $domain['optional'];
        }

        $findings = [];

        foreach ($classes as $class) {
            array_push(
                $findings,
                ...self::wrongMarksOf($class, $optional),
                ...self::unmarkedUsesOf($class, $marked),
                ...self::unmarkedDomainsOf($class, $optional),
                ...self::questionsOf($class),
            );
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
        return 'Name the domain as optional in dependencies(), and mark each class that needs it with RequiresOptionalDomain, also one '
            .'that uses a marked class. The engine leaves them out; no code asks whether a domain is there.';
    }

    /**
     * @param  string  $path
     * @param  ClassLike|null  $class
     * @param  array<Node>  $nodes
     * @return ClassFact
     */
    private static function factOf(string $path, ClassLike|null $class, array $nodes): array
    {
        $isDomain = $class !== null && DomainDependencyReader::isDomain($class);

        return [
            'path' => $path,
            'line' => $class?->getStartLine() ?? 0,
            'name' => $class?->namespacedName?->toString() ?? '',
            'isDomain' => $isDomain,
            'optional' => $isDomain
                ? array_map(DomainDependencyReader::classNamedBy(...), DomainDependencyReader::optionalOf($class))
                : [],
            'marks' => $class === null ? [] : DomainDependencyReader::marksOf($class),
            'uses' => self::linesOf(NodeIndex::findInstanceOf($nodes, Name::class)),
            'needs' => self::linesOf(self::namesOutsideLabelsIn($nodes)),
            'yielded' => self::linesOf(self::yieldedClassesIn($nodes)),
            'reads' => self::linesOf([
                ...array_map(
                    static fn (StaticCall $call): mixed => $call->class,
                    NodeIndex::findInstanceOf($nodes, StaticCall::class),
                ),
                ...array_map(static fn (ClassConstFetch $fetch): mixed => $fetch->class, array_filter(
                    NodeIndex::findInstanceOf($nodes, ClassConstFetch::class),
                    static fn (ClassConstFetch $fetch): bool => $fetch->name instanceof Identifier && $fetch->name->toString() !== 'class',
                )),
            ]),
            'questions' => [...self::questionLinesIn($nodes)],
        ];
    }

    /**
     * The line each class is named on first, by its full name.
     *
     * @param  array<mixed>  $names
     * @return array<string, int>
     */
    private static function linesOf(array $names): array
    {
        $lines = [];

        foreach ($names as $name) {
            if ($name instanceof Name) {
                $lines[DomainDependencyReader::fullNameOf($name)] ??= $name->getStartLine();
            }
        }

        return $lines;
    }

    /**
     * The classes the code names in anything but an attribute: the label of a domain that is off does nothing.
     *
     * @param  array<Node>  $nodes
     * @return list<Name>
     */
    private static function namesOutsideLabelsIn(array $nodes): array
    {
        $labels = NodeIndex::findInstanceOf(NodeIndex::findInstanceOf($nodes, Attribute::class), Name::class);

        return array_values(array_filter(
            NodeIndex::findInstanceOf($nodes, Name::class),
            static fn (Name $name): bool => ! in_array($name, $labels, true),
        ));
    }

    /**
     * The classes the code builds as it yields them: a job a handler yields runs only while its domains are on.
     *
     * @param  array<Node>  $nodes
     * @return list<Node>
     */
    private static function yieldedClassesIn(array $nodes): array
    {
        $classes = [];

        foreach (NodeIndex::findInstanceOf($nodes, Yield_::class) as $yield) {
            if ($yield->value instanceof New_) {
                $classes[] = $yield->value->class;
            }
        }

        return $classes;
    }

    /**
     * Where the code asks whether a class or a domain is there.
     *
     * @param  array<Node>  $nodes
     * @return list<int>
     */
    private static function questionLinesIn(array $nodes): array
    {
        $lines = [];

        foreach (NodeIndex::findInstanceOf($nodes, FuncCall::class) as $call) {
            if ($call->name instanceof Name && in_array($call->name->toLowerString(), self::QUESTIONS, true)) {
                $lines[] = $call->getStartLine();
            }
        }

        foreach (NodeIndex::findInstanceOf($nodes, Name::class) as $name) {
            if (DomainDependencyReader::fullNameOf($name) === DomainRegistry::class) {
                $lines[] = $name->getStartLine();
            }
        }

        return $lines;
    }

    /**
     * @param  ClassFact  $class
     * @param  array<string, list<string>>  $optional
     * @return list<string>
     */
    private static function wrongMarksOf(array $class, array $optional): array
    {
        $missing = array_diff($class['marks'], $optional[self::domainOf($class['name'])] ?? []);

        return array_values(array_map(
            static fn (string $domain): string => "{$class['path']}:{$class['line']}: marked for ".class_basename($domain)
                .', which its domain does not name as optional',
            $missing,
        ));
    }

    /**
     * Each marked class the class names without carrying its marks, or that a route file reads.
     *
     * @param  ClassFact  $class
     * @param  array<string, list<string>>  $marked
     * @return list<string>
     */
    private static function unmarkedUsesOf(array $class, array $marked): array
    {
        $isRouteFile = $class['name'] === '';
        $used = $isRouteFile ? $class['reads'] : $class['uses'];
        $findings = [];

        $usedOutsideYields = array_diff_key($used, $class['yielded']);

        foreach (array_intersect_key($usedOutsideYields, $marked) as $name => $line) {
            $isMarkedToo = array_diff($marked[$name], $class['marks']) === [];

            if (! $class['isDomain'] && ! $isMarkedToo) {
                $findings[] = "{$class['path']}:{$line}: ".($isRouteFile ? 'reads ' : 'uses ').class_basename($name)
                    .', which needs an optional domain';
            }
        }

        return $findings;
    }

    /**
     * Each optional domain of its own domain the class names a class of without being marked for it; a label of that
     * domain is fine.
     *
     * @param  ClassFact  $class
     * @param  array<string, list<string>>  $optional
     * @return list<string>
     */
    private static function unmarkedDomainsOf(array $class, array $optional): array
    {
        if ($class['isDomain']) {
            return [];
        }

        $findings = [];

        foreach (array_diff($optional[self::domainOf($class['name'])] ?? [], $class['marks']) as $domain) {
            foreach ($class['needs'] as $name => $line) {
                if (self::domainOf($name) === self::domainOf($domain)) {
                    $findings[] = "{$class['path']}:{$line}: names ".class_basename($name)
                        .' of '.class_basename($domain).', which is optional';

                    break;
                }
            }
        }

        return $findings;
    }

    /**
     * @param  ClassFact  $class
     * @return list<string>
     */
    private static function questionsOf(array $class): array
    {
        return array_map(
            static fn (int $line): string => "{$class['path']}:{$line}: asks whether something is there",
            array_values(array_unique($class['questions'])),
        );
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
                        'a wrong mark, an unmarked use, a read in a route file and a question are found, a class of the optional domain without a mark too; a marked part, a yielded one and a label are fine',
                        ['tests/Fixtures/OptionalDomains'],
                        [
                            'tests/Fixtures/OptionalDomains/Domains.php:26: marked for FieldsDomain, which its domain does not name as optional',
                            'tests/Fixtures/OptionalDomains/Domains.php:42: uses ZebraStallPage, which needs an optional domain',
                            'tests/Fixtures/OptionalDomains/Domains.php:45: asks whether something is there',
                            'tests/Fixtures/OptionalDomains/Domains.php:64: names Stable of StablesDomain, which is optional',
                            'tests/Fixtures/OptionalDomains/routes.php:8: reads ZebraStallPage, which needs an optional domain',
                        ],
                    ),
                ];
            }
        };
    }
}
