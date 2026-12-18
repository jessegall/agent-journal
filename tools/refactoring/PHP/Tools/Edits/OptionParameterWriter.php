<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ConstructorCallReader;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\OptionNodeBuilder;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Makes each listed nullable parameter of a constructor, given as Class::parameter, an Option: its type, its default and
 * its doc line, and the argument wherever the class is built or stands as an attribute. Its reads are left for a person.
 */
final class OptionParameterWriter extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  list<array{string, string}>  $parameters  each parameter's class, by its short name, and its own name
     */
    public function __construct(private readonly array $parameters) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        return new self(ConstructorParameterDropper::parametersIn($arguments));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeOptions(...),
        ];
    }

    /**
     * Makes every listed parameter an Option.
     */
    private function writeOptions(CodebaseTree $tree): void
    {
        foreach ($this->parameters as [$class, $parameter]) {
            $position = self::writeDeclaration($tree, $class, $parameter);

            if ($position !== null) {
                self::writeArguments($tree, $class, $position, $parameter);
            }
        }
    }

    /**
     * Makes the parameter an Option where it is declared, and gives its place; null when the class has no such parameter.
     */
    private static function writeDeclaration(CodebaseTree $tree, string $className, string $name): int|null
    {
        foreach ($tree->files([$className]) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $constructor = $class->getMethod('__construct');

                if ($class->name?->toString() === $className && $constructor !== null) {
                    return self::writeParameter($file, $constructor, $name);
                }
            }
        }

        return null;
    }

    /**
     * Writes the parameter of the constructor as an Option, with its default and its doc line.
     */
    private static function writeParameter(TreeFile $file, ClassMethod $constructor, string $name): int|null
    {
        foreach (array_values($constructor->params) as $position => $parameter) {
            if (! $parameter->var instanceof Variable || $parameter->var->name !== $name) {
                continue;
            }

            $parameter->type = OptionNodeBuilder::optionType();
            $parameter->default = $parameter->default === null ? null : self::optionOf($parameter->default);

            $comment = $constructor->getDocComment();

            if ($comment !== null) {
                $constructor->setDocComment(new Doc(DocumentationComment::withOptionParameter($comment->getText(), $name)));
            }

            $file->importAll(OptionNodeBuilder::classesIn($parameter));

            $file->markChanged();

            return $position;
        }

        return null;
    }

    /**
     * Writes the argument of the parameter as an Option at every call of the constructor.
     */
    private static function writeArguments(CodebaseTree $tree, string $className, int $position, string $name): void
    {
        foreach ($tree->files([$className]) as $file) {
            foreach (ConstructorCallReader::callsOf($file, $className) as $call) {
                $index = ConstructorCallReader::argumentIndexOf($call, $position, $name);
                $argument = $index === null ? null : $call->args[$index];

                if ($argument instanceof Arg) {
                    $argument->value = self::optionOf($argument->value);

                    $file->importAll(OptionNodeBuilder::classesIn($argument));

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * The value as an Option: new None() for null, and any other in a new Some().
     */
    private static function optionOf(Expr $value): Expr
    {
        $isNull = $value instanceof ConstFetch && $value->name->toLowerString() === 'null';

        return $isNull ? OptionNodeBuilder::none() : OptionNodeBuilder::some($value);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a nullable parameter becomes an Option with its default, its doc line and its arguments',
                        OptionParameterWriter::fromArguments(['PlankLabel::colours']),
                        [
                            'tests/Fixtures/RefactorTools/OptionParameters/PlankLabel.php',
                            'tests/Fixtures/RefactorTools/OptionParameters/LabelledPlank.php',
                        ],
                    ),
                ];
            }
        };
    }
}
