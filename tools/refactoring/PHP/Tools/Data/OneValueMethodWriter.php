<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\OneValueBuild;
use Tests\Architecture\Support\OneValueBuildReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what OneValueBuildValidator finds: writes the maker named after the value's class in the value class, once,
 * and builds from the value alone. A class outside the project is listed. Run as
 * php tools/refactor one-value-methods [--apply].
 */
final class OneValueMethodWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a build.
     */
    private const array MENTIONS = [
        '::from([',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeMakers(...),
        ];
    }

    /**
     * Writes each maker and rewrites each build.
     */
    private function writeMakers(CodebaseTree $tree): void
    {
        $isEnum = static fn (string $class): bool => $tree->classDeclaration($class) instanceof Enum_;

        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach (OneValueBuildReader::buildsIn($file->statements, $isEnum) as $build) {
                $class = $tree->classDeclaration($build->builtClass);

                if (! $class instanceof Class_) {
                    fwrite(STDERR, "by hand: {$file->path}:{$build->call->getStartLine()}: {$build->builtClass} is not in the project\n");

                    continue;
                }

                if ($class->getMethod($build->methodName()) === null) {
                    self::addMethod($tree, $class, $build);
                }

                $build->call->args = [
                    new Arg($build->value),
                ];

                $file->markChanged();
            }
        }
    }

    /**
     * Writes the maker in the value class and imports the value's class there.
     */
    private static function addMethod(CodebaseTree $tree, Class_ $class, OneValueBuild $build): void
    {
        $parameter = new Variable($build->key);
        $short = substr($build->valueClass, (int) strrpos($build->valueClass, '\\') + 1);
        $values = new Array_([new ArrayItem($parameter, new String_($build->key))]);
        $body = new Return_(new StaticCall(new Name('self'), 'from', [new Arg($values)]));

        $method = new ClassMethod(new Identifier($build->methodName()), [
            'flags' => Modifiers::PUBLIC | Modifiers::STATIC,
            'params' => [
                new Param($parameter, type: new Name($short)),
            ],
            'returnType' => new Identifier('self'),
            'stmts' => [
                $body,
            ],
        ]);

        $method->setDocComment(new Doc("/**\n     * The value with only its {$build->key} given.\n     */"));

        $position = self::positionAfterConstructor($class);

        array_splice($class->stmts, $position, 0, [$method]);

        $file = $tree->declaringFileOf($build->builtClass);

        $file?->import($build->valueClass);

        $file?->markChanged();
    }

    /**
     * The place right after the constructor, or the first method when the class has none.
     */
    private static function positionAfterConstructor(Class_ $class): int
    {
        foreach ($class->stmts as $index => $statement) {
            if ($statement instanceof ClassMethod && $statement->name->toLowerString() === '__construct') {
                return $index + 1;
            }
        }

        foreach ($class->stmts as $index => $statement) {
            if ($statement instanceof ClassMethod) {
                return $index;
            }
        }

        return count($class->stmts);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a build from one enum case gets its maker and builds from the case alone',
                        new OneValueMethodWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OneValueBuilds/LampStatus.php',
                            'tests/Fixtures/RefactorTools/OneValueBuilds/UpdateLampData.php',
                            'tests/Fixtures/RefactorTools/OneValueBuilds/LampSwitch.php',
                        ],
                    ),
                ];
            }
        };
    }
}
