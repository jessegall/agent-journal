<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Domains\ChildModel;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Support\ModelSectionReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\DocumentationComment;

/**
 * A child model that changes a model which is neither itself nor one of its own children, such as a sibling under the
 * same root: that work belongs to the root. Each fault is "path:line<TAB>Child changes Other::method: let Root do it".
 *
 * @phpstan-type Fact array{0: string, 1: string, 2?: string, 3?: list<string>|string, 4?: int, 5?: string}
 *
 * @extends CodeValidator<array<int, mixed>>
 */
final readonly class SiblingChangeValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'sibling-changes:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (ModelClassReader::in($file) as $model) {
            $name = $model->namespacedName?->toString() ?? '';

            $facts[] = [
                'model',
                $name,
                self::rootOf($model),
                ModelSectionReader::publicWritersOf($file->code, $model),
            ];

            if (! ParsedFile::extendsType($name, ChildModel::class)) {
                continue;
            }

            $namespace = $model->namespacedName->slice(0, -1)?->toString() ?? '';

            foreach ($model->getMethods() as $method) {
                foreach (self::callsIn($method, $namespace) as [$line, $class, $called]) {
                    $facts[] = [
                        'call',
                        $name,
                        $file->path,
                        $class,
                        $line,
                        $called,
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $models = [];
        $calls = [];

        foreach ($facts as $fileFacts) {
            foreach ($fileFacts as $fact) {
                if ($fact[0] === 'model') {
                    $models[$fact[1]] = [
                        $fact[2],
                        $fact[3],
                    ];
                } else {
                    $calls[] = $fact;
                }
            }
        }

        $faults = [];

        foreach ($calls as [, $child, $path, $class, $line, $called]) {
            $isSibling = isset($models[$class]) && $class !== $child && $models[$class][0] !== $child;

            if ($isSibling && in_array($called, $models[$class][1], true)) {
                $root = self::shortName($models[$child][0] ?? '');

                $faults[] = "{$path}:{$line}\t".self::shortName($child).' changes '.self::shortName($class)."::{$called}: let {$root} do it";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A child model changes only itself and its own children; work across siblings belongs to their root, '
            .'which creates the one and changes the other.';
    }

    // ----------[ Internals ]----------

    /**
     * The class the model's root() relation belongs to; empty for a model without one.
     */
    private static function rootOf(Class_ $model): string
    {
        $returns = NodeIndex::findInstanceOf($model->getMethod('root')->stmts ?? [], Return_::class);
        $classes = NodeIndex::findInstanceOf($returns, ClassConstFetch::class);

        if (isset($classes[0]) && $classes[0]->class instanceof Name) {
            return $classes[0]->class->toString();
        }

        return '';
    }

    /**
     * Each call in the method on a record whose class the method declares, by a parameter or a parameter's list:
     * its line, the record's class and the method called.
     *
     * @param  ClassMethod  $method
     * @param  string  $namespace
     * @return list<array{int, string, string}>
     */
    private static function callsIn(ClassMethod $method, string $namespace): array
    {
        $types = self::variableTypesOf($method, $namespace);
        $calls = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
            $variable = $call->var instanceof Variable && is_string($call->var->name) ? $call->var->name : '';

            if (isset($types[$variable]) && $call->name instanceof Identifier) {
                $calls[] = [
                    $call->getStartLine(),
                    $types[$variable],
                    $call->name->toString(),
                ];
            }
        }

        return $calls;
    }

    /**
     * The class of each variable the method declares: a parameter typed with a class, and the value of a loop over a
     * parameter its doc comment lists as list<Class>.
     *
     * @param  ClassMethod  $method
     * @param  string  $namespace
     * @return array<string, string>
     */
    private static function variableTypesOf(ClassMethod $method, string $namespace): array
    {
        $types = [];
        $listed = DocumentationComment::parameterTypesOf($method->getDocComment()?->getText() ?? '/** */');

        foreach ($method->params as $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

            if ($parameter->type instanceof Name) {
                $types[$name] = $parameter->type->toString();
            }
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Foreach_::class) as $loop) {
            $source = $loop->expr instanceof Variable && is_string($loop->expr->name) ? $loop->expr->name : '';
            $element = self::elementOf($listed[$source] ?? '', $namespace);

            if ($element !== '' && $loop->valueVar instanceof Variable && is_string($loop->valueVar->name)) {
                $types[$loop->valueVar->name] = $element;
            }
        }

        return $types;
    }

    /**
     * The class of the items of a list<Class> type, taken to stand in the model's own namespace as the models of one
     * domain do; empty for any other type.
     */
    private static function elementOf(string $type, string $namespace): string
    {
        $isList = str_starts_with($type, 'list<') && str_ends_with($type, '>');
        $short = $isList ? substr($type, 5, -1) : '';

        if ($short === '' || str_contains($short, '|') || ctype_lower($short[0])) {
            return '';
        }

        return "{$namespace}\\{$short}";
    }

    /**
     * The last part of a class name.
     */
    private static function shortName(string $class): string
    {
        $names = explode('\\', $class);

        return end($names);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a child changing a sibling is found; one changing its own child is not',
                        [
                            'tests/Fixtures/SiblingChanges',
                        ],
                        [
                            "tests/Fixtures/SiblingChanges/Book.php:27\tBook changes Label::stickOn: let Shelf do it",
                            "tests/Fixtures/SiblingChanges/Book.php:30\tBook changes Label::stickOn: let Shelf do it",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
