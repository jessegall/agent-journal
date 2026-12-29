<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use App\Engine\Utils\Contracts\Reader;
use App\Http\Pages\Contracts\PageReader;
use Illuminate\Database\Eloquent;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Override;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Traversable;

/**
 * Requires classes named Reader to expose one typed answer.
 *
 * @phpstan-type Method array{
 *     public: bool, static: bool, parameters: int, typedSubject: bool, batchSubject: bool,
 *     returnsAnswer: bool, array: bool, factory: bool
 * }
 * @phpstan-type Declaration array{
 *     name: string, reader: bool, line: int, parent: string, interfaces: list<string>,
 *     traits: list<string>, methods: array<string, Method>
 * }
 *
 * @extends CodeValidator<Declaration>
 */
final readonly class ReaderShapeValidator extends CodeValidator
{
    private const array BATCH_TYPES = [
        'array',
        'iterable',
        Traversable::class,
        Enumerable::class,
        Collection::class,
        Eloquent\Collection::class,
    ];

    /**
     * @param  list<string>  $baseline
     */
    public function __construct(private array $baseline = ReaderShapeBaseline::CLASSES) {}

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $declarations = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $name = $type->namespacedName?->toString();

            if ($name === null) {
                continue;
            }

            $interfaces = match (true) {
                $type instanceof Class_ => $type->implements,
                $type instanceof Interface_ => $type->extends,
                default => [],
            };
            $traits = [];
            $methods = [];

            foreach ($type->stmts as $statement) {
                if ($statement instanceof TraitUse) {
                    array_push($traits, ...array_map(self::nameOf(...), $statement->traits));
                }

                if ($statement instanceof ClassMethod) {
                    $methods[$statement->name->toLowerString()] = self::methodOf($statement, $name);
                }
            }

            $declarations[] = [
                'name' => $name,
                'reader' => $type instanceof Class_ && str_ends_with($name, 'Reader'),
                'line' => $type->getStartLine(),
                'parent' => $type instanceof Class_ ? $type->extends?->toString() ?? '' : '',
                'interfaces' => array_map(self::nameOf(...), $interfaces),
                'traits' => $traits,
                'methods' => $methods,
            ];
        }

        return $declarations;
    }

    #[Override]
    public function validate(array $facts): array
    {
        $declarations = array_column(array_merge([], ...array_values($facts)), null, 'name');
        $baseline = array_fill_keys($this->baseline, true);
        $findings = [];

        foreach ($facts as $path => $types) {
            $file = CodeValidatorRegistry::relativePathOf($path);
            $builtIn = str_starts_with($file, 'app/') || str_starts_with($file, 'domain/');

            foreach ($types as $type) {
                if (! $type['reader']) {
                    continue;
                }

                $name = $type['name'];
                $listed = $builtIn && isset($baseline[$name]);
                $valid = self::hasReaderShape($type, $declarations);
                $location = "{$file}:{$type['line']}";

                if ($valid && $listed) {
                    $findings[] = "{$location} Remove {$name} from the reader baseline";
                }

                if (! $valid && ! $listed) {
                    $findings[] = "{$location} {$name} does not have a reader shape";
                }
            }
        }

        sort($findings);

        return $findings;
    }

    #[Override]
    public function message(): string
    {
        return 'Give a Reader one typed read method and use PageReader for reload signals, '
            .'or name the class for its job.';
    }

    /**
     * Gives the fully qualified name recorded by the parser.
     */
    private static function nameOf(Name $name): string
    {
        return $name->toString();
    }

    /**
     * Gives the signature facts that determine whether the method belongs on a reader.
     *
     * @return Method
     */
    private static function methodOf(ClassMethod $method, string $owner): array
    {
        $return = $method->returnType;
        $type = $return instanceof Name || $return instanceof Identifier ? $return->toString() : '';
        $subject = $method->params[0] ?? null;
        $subjectType = $subject?->type;

        return [
            'public' => $method->isPublic(),
            'static' => $method->isStatic(),
            'parameters' => count($method->params),
            'typedSubject' => $subject !== null && $subject->type !== null && $subject->default === null
                && ! $subject->variadic && ! $subject->byRef,
            'batchSubject' => ($subjectType instanceof Name || $subjectType instanceof Identifier)
                && in_array($subjectType->toString(), self::BATCH_TYPES, true),
            'returnsAnswer' => $return !== null && ! in_array($type, ['mixed', 'void', 'never'], true),
            'array' => $type === 'array',
            'factory' => $method->isStatic() && in_array($type, ['self', 'static', $owner], true),
        ];
    }

    /**
     * Whether the public methods give a context answer, a page answer or an answer for a supplied subject.
     *
     * @param  Declaration  $type
     * @param  array<string, Declaration>  $declarations
     */
    private static function hasReaderShape(array $type, array $declarations): bool
    {
        $family = self::familyOf($type, $declarations);
        $page = isset($family[PageReader::class]);
        $contract = $page || isset($family[Reader::class]);
        $methods = self::methodsOf($type, $declarations);
        $read = $methods['read'] ?? null;

        if ($read === null || ! $read['public'] || $read['static'] || ! $read['returnsAnswer']) {
            return false;
        }

        if ($read['parameters'] !== ($contract ? 0 : 1) || (! $contract && ! $read['typedSubject'])) {
            return false;
        }

        $signals = $methods['reloadsignals'] ?? null;

        if ($page && ($signals === null || ! $signals['public'] || $signals['static']
            || $signals['parameters'] !== 0 || ! $signals['array'])) {
            return false;
        }

        foreach ($methods as $name => $method) {
            if (! self::isReaderMethod($name, $method, $page, $contract)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether a method belongs on the public surface of this shape.
     *
     * @param  Method  $method
     */
    private static function isReaderMethod(string $name, array $method, bool $page, bool $contract): bool
    {
        if (! $method['public'] || $method['factory'] || in_array($name, ['__construct', 'read'], true)) {
            return true;
        }

        if ($page && $name === 'reloadsignals') {
            return true;
        }

        return ! $contract && $name === 'readmany' && ! $method['static'] && $method['parameters'] === 1
            && $method['typedSubject'] && $method['batchSubject'] && $method['returnsAnswer'];
    }

    /**
     * Gives the class and interface names reachable from this declaration.
     *
     * @param  Declaration  $type
     * @param  array<string, Declaration>  $declarations
     * @param  array<string, true>  $seen
     * @return array<string, true>
     */
    private static function familyOf(array $type, array $declarations, array $seen = []): array
    {
        foreach ([$type['parent'], ...$type['interfaces']] as $name) {
            if ($name === '' || isset($seen[$name])) {
                continue;
            }

            $seen[$name] = true;

            if (isset($declarations[$name])) {
                $seen = self::familyOf($declarations[$name], $declarations, $seen);
            }
        }

        return $seen;
    }

    /**
     * Gives the methods visible from the class, with its own declarations taking precedence.
     *
     * @param  Declaration  $type
     * @param  array<string, Declaration>  $declarations
     * @return array<string, Method>
     */
    private static function methodsOf(array $type, array $declarations): array
    {
        $methods = $type['methods'];

        foreach ([...$type['traits'], $type['parent']] as $name) {
            if (isset($declarations[$name])) {
                $methods += self::methodsOf($declarations[$name], $declarations);
            }
        }

        return $methods;
    }

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            public function test_the_project_keeps_the_reader_shapes(): void
            {
                $this->assertSame([], CodeValidatorRegistry::findingsOf(ReaderShapeValidator::class));
            }

            public function test_the_extension_checker_applies_the_reader_rule(): void
            {
                $folder = base_path('tests/Fixtures/ReaderShapes/Extension');
                $result = CodeValidatorRegistry::extensionFindings(
                    $folder,
                    'Extension\\ReaderShapes\\',
                    [$folder.'/src/Readers.php'],
                    only: [ReaderShapeValidator::class],
                );

                $this->assertSame([
                    ReaderShapeValidator::class => [
                        'tests/Fixtures/ReaderShapes/Extension/src/Readers.php:12 '
                            .'Extension\\ReaderShapes\\BrokenReader does not have a reader shape',
                    ],
                ], $result['findings']);
            }

            public function test_the_baseline_only_covers_built_in_readers_still_waiting(): void
            {
                $accepted = ParsedFile::fromPath(base_path('tests/Fixtures/ReaderShapes/Accepted.php'));
                $rejected = ParsedFile::fromPath(base_path('tests/Fixtures/ReaderShapes/Rejected.php'));
                $namespace = 'Tests\\Fixtures\\ReaderShapes\\';
                $rule = new ReaderShapeValidator([$namespace.'ContextReader', $namespace.'MissingContractReader']);
                $valid = $rule->collect($accepted);
                $invalid = $rule->collect($rejected);
                $builtIn = $rule->validate([
                    base_path('app/Accepted.php') => $valid,
                    base_path('app/Rejected.php') => $invalid,
                ]);
                $outside = $rule->validate([$accepted->path => $valid, $rejected->path => $invalid]);

                $this->assertContains(
                    "app/Accepted.php:19 Remove {$namespace}ContextReader from the reader baseline",
                    $builtIn,
                );
                $this->assertNotContains(
                    "app/Rejected.php:8 {$namespace}MissingContractReader does not have a reader shape",
                    $builtIn,
                );
                $this->assertContains(
                    "tests/Fixtures/ReaderShapes/Rejected.php:8 {$namespace}MissingContractReader "
                        .'does not have a reader shape',
                    $outside,
                );
            }

            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('accepts each reader shape and rejects extra or untyped reads', [
                        'tests/Fixtures/ReaderShapes/Accepted.php',
                        'tests/Fixtures/ReaderShapes/Rejected.php',
                    ], [
                        'tests/Fixtures/ReaderShapes/Rejected.php:13 Tests\Fixtures\ReaderShapes\OptionalSubjectReader '
                            .'does not have a reader shape',
                        'tests/Fixtures/ReaderShapes/Rejected.php:18 Tests\Fixtures\ReaderShapes\ExtraAnswerReader '
                            .'does not have a reader shape',
                        'tests/Fixtures/ReaderShapes/Rejected.php:24 Tests\Fixtures\ReaderShapes\SignalsOnlyReader '
                            .'does not have a reader shape',
                        'tests/Fixtures/ReaderShapes/Rejected.php:29 Tests\Fixtures\ReaderShapes\UntypedReader '
                            .'does not have a reader shape',
                        'tests/Fixtures/ReaderShapes/Rejected.php:34 Tests\Fixtures\ReaderShapes\ScalarBatchReader '
                            .'does not have a reader shape',
                        'tests/Fixtures/ReaderShapes/Rejected.php:40 Tests\Fixtures\ReaderShapes\ContractArgumentReader '
                            .'does not have a reader shape',
                        'tests/Fixtures/ReaderShapes/Rejected.php:8 Tests\Fixtures\ReaderShapes\MissingContractReader '
                            .'does not have a reader shape',
                    ]),
                ];
            }
        };
    }
}
