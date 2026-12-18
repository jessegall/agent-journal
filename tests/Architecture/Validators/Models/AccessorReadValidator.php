<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model's Attribute accessor is read by its snake case column name ($this->start_unavailable_reason), as the generated
 * property block names it, never by its camel case method name ($this->startUnavailableReason). Per file it gives each
 * camel case accessor as ['accessor', model, name] and each camel case read as ['read', line, class, name].
 *
 * @extends CodeValidator<array{0: string, 1: int|string, 2: string, 3?: string}>
 */
final readonly class AccessorReadValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'accessor-reads:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch('#(^|/)domain/(?:Core/)?[^/]+/tests/#', $file->path) === 1) {
            return [];
        }

        $facts = [];

        foreach (self::accessorsOf($file) as $model => $names) {
            foreach ($names as $name) {
                $facts[] = [
                    'accessor',
                    $model,
                    $name,
                ];
            }
        }

        foreach (self::typedReads($file) as [$line, $class, $name]) {
            $facts[] = [
                'read',
                $line,
                $class,
                $name,
            ];
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Read each accessor by its snake case column name.';
    }

    /**
     * The reads of an accessor by its camel case name, as "file:line<TAB>fault", from each file's facts.
     *
     * @param  array<string, list<array{0: string, 1: int|string, 2: string, 3?: string}>>  $factsByFile
     * @return list<string>
     */
    public static function faultsOf(array $factsByFile): array
    {
        $accessors = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                if ($fact[0] === 'accessor') {
                    $accessors[$fact[1]][] = $fact[2];
                }
            }
        }

        $faults = [];

        foreach ($factsByFile as $file => $facts) {
            foreach ($facts as $fact) {
                $read = $fact[3] ?? '';

                if ($fact[0] === 'read' && in_array($read, $accessors[$fact[2]] ?? [], true)) {
                    $snake = Str::snake($read);

                    $faults[] = "{$file}:{$fact[1]}\treads {$fact[2]}'s accessor as ->{$read}: read it as ->{$snake}";
                }
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * The camel case Attribute accessors each model of the file declares, by the model's class name.
     *
     * @param  ParsedFile  $file
     * @return array<string, list<string>>
     */
    private static function accessorsOf(ParsedFile $file): array
    {
        $accessors = [];

        foreach (ModelClassReader::in($file) as $class) {
            if ($class->namespacedName === null) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                $name = $method->name->toString();
                $isAttribute = $method->returnType instanceof Node\Name && $method->returnType->getLast() === 'Attribute';

                if ($isAttribute && self::regexMatch('/[A-Z]/', $name) === 1) {
                    $accessors[$class->namespacedName->toString()][] = $name;
                }
            }
        }

        return $accessors;
    }

    /**
     * The camel case property reads of the file whose receiver has a known class: $this inside a class, or a parameter
     * declared with a class. Each is its line, the receiver's class and the property's name.
     *
     * @param  ParsedFile  $file
     * @return list<array{int, string, string}>
     */
    private static function typedReads(ParsedFile $file): array
    {
        $reads = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $className = $class->namespacedName?->toString();

            foreach (NodeIndex::findInstanceOf([$class], FunctionLike::class) as $function) {
                $types = self::parameterClasses($function);

                if ($className !== null) {
                    $types['this'] = $className;
                }

                foreach (NodeIndex::findInstanceOf($function->getStmts() ?? [], Expr::class) as $fetch) {
                    foreach (self::namedReadOf($fetch) as [$variable, $name]) {
                        $type = $types[$variable] ?? null;

                        if ($type !== null && self::regexMatch('/[A-Z]/', $name) === 1) {
                            $reads[] = [
                                $fetch->getStartLine(),
                                $type,
                                $name,
                            ];
                        }
                    }
                }
            }
        }

        return $reads;
    }

    /**
     * The parameters of a function or closure declared with a class, by the parameter's name.
     *
     * @param  FunctionLike  $function
     * @return array<string, string>
     */
    private static function parameterClasses(FunctionLike $function): array
    {
        $classes = [];

        foreach ($function->getParams() as $parameter) {
            $type = $parameter->type instanceof Node\NullableType ? $parameter->type->type : $parameter->type;

            if ($type instanceof Node\Name && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $classes[$parameter->var->name] = $type->toString();
            }
        }

        return $classes;
    }

    /**
     * The variable and the property a node reads by their written names; none for any other node.
     *
     * @param  Node  $node
     * @return Option<array{string, string}>
     */
    private static function namedReadOf(Node $node): Option
    {
        if (! $node instanceof PropertyFetch && ! $node instanceof NullsafePropertyFetch) {
            return None::create();
        }

        $variable = $node->var instanceof Variable ? $node->var->name : null;
        $isNamed = is_string($variable) && $node->name instanceof Node\Identifier;

        if ($isNamed) {
            return new Some([$variable, $node->name->toString()]);
        }

        return None::create();
    }

    // ----------[ Tests ]----------

    /**
     * A model's Attribute accessor is read by its snake case name, as the generated @property block names it, never by its
     * camel case method name, though Laravel resolves both.
     * AccessorReadValidator lists every other.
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
                    new FixtureCase('no accessor is read by its camel case name', ['tests/Fixtures/AccessorReads'], [
                        [
                            'accessor',
                            'Tests\Fixtures\AccessorReads\Package',
                            'trackingLabel',
                        ],
                        [
                            'read',
                            20,
                            'Tests\Fixtures\AccessorReads\Package',
                            'trackingLabel',
                        ],
                        [
                            'read',
                            15,
                            'Tests\Fixtures\AccessorReads\Package',
                            'trackingLabel',
                        ],
                    ]),
                    new FixtureCase('camel case reads are listed and snake case reads are not', ['tests/Fixtures/AccessorReads'], [
                        [
                            'accessor',
                            'Tests\Fixtures\AccessorReads\Package',
                            'trackingLabel',
                        ],
                        [
                            'read',
                            20,
                            'Tests\Fixtures\AccessorReads\Package',
                            'trackingLabel',
                        ],
                        [
                            'read',
                            15,
                            'Tests\Fixtures\AccessorReads\Package',
                            'trackingLabel',
                        ],
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Read each accessor by its snake case name: ';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/AccessorReads';

            public function test_no_accessor_is_read_by_its_camel_case_name(): void
            {
                $output = $this->validateOutput('app', 'domain');

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_camel_case_reads_are_listed_and_snake_case_reads_are_not(): void
            {
                preg_match_all('#AccessorReads/(\w+)\.php:(\d+)\t#', $this->validateOutput(self::FIXTURE), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);

                $this->assertSame(
                    [
                        'Package:20',
                        'PackageService:15',
                    ],
                    $actual,
                );
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                $facts = self::validatorFindings(AccessorReadValidator::class, array_values($paths));

                return implode("\n", AccessorReadValidator::faultsOf($facts));
            }
        };
    }
}
