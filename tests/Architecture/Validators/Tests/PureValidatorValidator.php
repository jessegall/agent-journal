<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A validator works only from the parsed file it is handed, and a refactor tool or step only from the shared tree it is
 * handed: no regular expression of its own, no file read, write or listing, no parsing, reflection, tree walk or process
 * of its own; it searches through NodeIndex or the tree and asks what it was handed.
 *
 * @extends CodeValidator<string>
 */
final readonly class PureValidatorValidator extends CodeValidator
{
    /**
     * PHP functions that match text by a regular expression, read, write, list or state files.
     */
    private const array FORBIDDEN_FUNCTIONS = [
        'preg_match',
        'preg_match_all',
        'preg_replace',
        'preg_replace_callback',
        'preg_split',
        'preg_grep',
        'preg_quote',
        'file_get_contents',
        'file',
        'fopen',
        'fread',
        'fgets',
        'glob',
        'scandir',
        'opendir',
        'readdir',
        'is_file',
        'is_dir',
        'file_exists',
        'filemtime',
        'filesize',
        'sha1_file',
        'md5_file',
        'file_put_contents',
        'fwrite',
        'unlink',
        'mkdir',
        'rename',
        'copy',
        'token_get_all',
        'class_exists',
        'interface_exists',
        'method_exists',
        'is_a',
        'is_subclass_of',
        'call_user_func',
        'call_user_func_array',
        'shell_exec',
        'exec',
        'system',
        'passthru',
        'proc_open',
    ];

    /**
     * Classes a validator may not call statically: each reads files, parses or reflects on its own.
     */
    private const array FORBIDDEN_STATIC_CLASSES = [
        'App\Engine\Reflection\Reflector',
        'Tests\Support\ScanCache\DomainFileReader',
        'Tests\Support\ScanCache\ScanCache',
        'Tests\Support\ScanCache\ParsedTreeCache',
        'Illuminate\\Support\\Facades\\File',
    ];

    /**
     * Classes a validator may not make: each reads files, parses, reflects or runs a process.
     */
    private const array FORBIDDEN_NEW_CLASSES = [
        'ReflectionClass',
        'ReflectionMethod',
        'ReflectionProperty',
        'ReflectionFunction',
        'ReflectionEnum',
        'ReflectionObject',
        'ReflectionNamedType',
        'ReflectionParameter',
        'SplFileObject',
        'SplFileInfo',
        'RecursiveDirectoryIterator',
        'DirectoryIterator',
        'FilesystemIterator',
        'Symfony\\Component\\Process\\Process',
        'Symfony\\Component\\Finder\\Finder',
        'PhpParser\\ParserFactory',
        'PhpParser\\NodeFinder',
        'PhpParser\\NodeTraverser',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'pure-validator:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('tests/Architecture'),
            base_path('tools/refactoring/PHP/Tools'),
            base_path('tools/refactoring/PHP/Steps'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $validators = array_filter($classes, self::isPureCode(...));
        $findings = [];

        foreach ($validators as $validator) {
            $judging = array_filter($validator->stmts, self::isJudgingCode(...));
            $faults = NodeIndex::find($judging, self::isForbidden(...));

            foreach ($faults as $fault) {
                $location = substr($file->path, strlen(base_path()) + 1).':'.$fault->getStartLine();

                $findings[] = $location.' '.self::nameOf($fault);
            }
        }

        return $findings;
    }

    /**
     * Whether the member judges or changes code: a validator's own tests() is a test, which may read the project.
     */
    private static function isJudgingCode(Node $member): bool
    {
        return ! $member instanceof ClassMethod || $member->name->toString() !== 'tests';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A validator works only from the parsed file, a refactor tool or step only from the shared tree: read what '
            .'it is handed instead.';
    }

    /**
     * Whether the class must stay pure: an architecture validator, a refactor tool or a refactor step.
     */
    private static function isPureCode(Class_ $class): bool
    {
        $parent = $class->extends?->toString();
        $contracts = array_map(self::contractNameOf(...), $class->implements);

        return in_array($parent, [CodeValidator::class, RefactorTool::class], true)
            || in_array(RefactorStep::class, $contracts, true);
    }

    /**
     * @param  Name  $contract
     * @return string
     */
    private static function contractNameOf(Name $contract): string
    {
        return $contract->toString();
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isForbidden(Node $node): bool
    {
        return match (true) {
            $node instanceof FuncCall && $node->name instanceof Name => in_array(
                self::functionNameOf($node->name),
                self::FORBIDDEN_FUNCTIONS,
                true,
            ),
            $node instanceof FuncCall => self::callsAFunctionByName($node),
            $node instanceof StaticCall => $node->class instanceof Name
                && self::isForbiddenStatic($node->class->toString(), $node->name),
            $node instanceof New_ => $node->class instanceof Name
                && in_array(ltrim($node->class->toString(), '\\'), self::FORBIDDEN_NEW_CLASSES, true),
            default => false,
        };
    }

    /**
     * Whether a dynamic call runs a function named by a string, the way round the list of refused functions; calling
     * a closure the rule was handed is no such call.
     */
    private static function callsAFunctionByName(FuncCall $call): bool
    {
        if (! $call->name instanceof Variable || ! is_string($call->name->name)) {
            return ! $call->name instanceof Variable;
        }

        $function = self::enclosingFunctionOf($call);
        $assignments = $function === null ? [] : NodeIndex::findInstanceOf($function, Assign::class);
        $name = $call->name->name;

        foreach ($assignments as $assignment) {
            $isSameVariable = $assignment->var instanceof Variable && $assignment->var->name === $name;

            if ($isSameVariable && $assignment->expr instanceof Scalar\String_) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Node  $node
     * @return FunctionLike|null
     */
    private static function enclosingFunctionOf(Node $node): FunctionLike|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof FunctionLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent;
    }

    /**
     * The function a call names, lowercase and without its namespace, read through an imported alias.
     */
    private static function functionNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName') ?? $name->getAttribute('namespacedName') ?? $name;
        $segments = explode('\\', $resolved->toString());

        return strtolower(end($segments));
    }

    /**
     * @param  string  $class
     * @param  Node  $method
     * @return bool
     */
    private static function isForbiddenStatic(string $class, Node $method): bool
    {
        $isParsedFileReader = $class === ParsedFile::class
            && $method instanceof Node\Identifier
            && in_array($method->toString(), ['fromPath', 'fromCode'], true);

        return $isParsedFileReader || in_array(ltrim($class, '\\'), self::FORBIDDEN_STATIC_CLASSES, true);
    }

    /**
     * @param  Node  $node
     * @return string
     */
    private static function nameOf(Node $node): string
    {
        return match (true) {
            $node instanceof FuncCall && $node->name instanceof Name => self::functionNameOf($node->name).'()',
            $node instanceof FuncCall => 'a dynamic function call',
            $node instanceof StaticCall && $node->class instanceof Name => $node->class->toString().'::',
            $node instanceof New_ && $node->class instanceof Name => 'new '.$node->class->toString(),
            default => $node->getType(),
        };
    }

    // ----------[ Tests ]----------

    /**
     * The rule that keeps every architecture validator pure finds each way around the parsed file, an imported alias, a
     * dynamic call, call_user_func and a tree walk of its own included, and passes a validator that searches through
     * NodeIndex and reads only the parsed file's facts.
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
                    new FixtureCase('every way around the parsed file is found and a pure validator passes', ['tests/Fixtures/PureValidators'], [
                        'tests/Fixtures/PureValidators/ImpureRefactorTool.php:23 file_get_contents()',
                        'tests/Fixtures/PureValidators/ImpureRefactorTool.php:24 file_put_contents()',
                        'tests/Fixtures/PureValidators/ImpureRefactorTool.php:25 new PhpParser\ParserFactory',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:27 preg_match()',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:28 preg_match()',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:29 file_get_contents()',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:30 App\Engine\Reflection\Reflector::',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:31 new ReflectionClass',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:32 new Symfony\Component\Process\Process',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:33 Tests\Support\ScanCache\ParsedFile::',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:35 a dynamic function call',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:36 call_user_func()',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:37 new PhpParser\NodeFinder',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:38 new PhpParser\NodeTraverser',
                    ]),
                    new FixtureCase('a refactor tool that goes round the shared tree is found and a pure one passes', ['tests/Fixtures/PureValidators'], [
                        'tests/Fixtures/PureValidators/ImpureRefactorTool.php:23 file_get_contents()',
                        'tests/Fixtures/PureValidators/ImpureRefactorTool.php:24 file_put_contents()',
                        'tests/Fixtures/PureValidators/ImpureRefactorTool.php:25 new PhpParser\ParserFactory',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:27 preg_match()',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:28 preg_match()',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:29 file_get_contents()',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:30 App\Engine\Reflection\Reflector::',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:31 new ReflectionClass',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:32 new Symfony\Component\Process\Process',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:33 Tests\Support\ScanCache\ParsedFile::',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:35 a dynamic function call',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:36 call_user_func()',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:37 new PhpParser\NodeFinder',
                        'tests/Fixtures/PureValidators/ImpureValidator.php:38 new PhpParser\NodeTraverser',
                    ]),
                ];
            }

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/PureValidators';

            public function test_every_way_around_the_parsed_file_is_found_and_a_pure_validator_passes(): void
            {
                $impure = CodeValidatorRegistry::findings(PureValidatorValidator::class, [
                    base_path(self::FIXTURES.'/ImpureValidator.php'),
                ]);

                $pure = CodeValidatorRegistry::findings(PureValidatorValidator::class, [
                    base_path(self::FIXTURES.'/PureValidator.php'),
                ]);

                $actual = array_map(self::faultOf(...), $impure);

                $this->assertSame([
                    'preg_match()',
                    'preg_match()',
                    'file_get_contents()',
                    'App\Engine\Reflection\Reflector::',
                    'new ReflectionClass',
                    'new Symfony\\Component\\Process\\Process',
                    'Tests\Support\ScanCache\ParsedFile::',
                    'a dynamic function call',
                    'call_user_func()',
                    'new PhpParser\\NodeFinder',
                    'new PhpParser\\NodeTraverser',
                ], $actual);

                $this->assertSame([], $pure);
            }

            public function test_a_refactor_tool_that_goes_round_the_shared_tree_is_found_and_a_pure_one_passes(): void
            {
                $impure = CodeValidatorRegistry::findings(PureValidatorValidator::class, [
                    base_path(self::FIXTURES.'/ImpureRefactorTool.php'),
                ]);

                $pure = CodeValidatorRegistry::findings(PureValidatorValidator::class, [
                    base_path(self::FIXTURES.'/PureRefactorTool.php'),
                ]);

                $actual = array_map(self::faultOf(...), $impure);

                $this->assertSame([
                    'file_get_contents()',
                    'file_put_contents()',
                    'new PhpParser\\ParserFactory',
                ], $actual);

                $this->assertSame([], $pure);
            }

            /**
             * @param  string  $finding
             * @return string
             */
            private static function faultOf(string $finding): string
            {
                return explode(' ', $finding, 2)[1];
            }
        };
    }
}
