<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\ParameterTagValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentedType;
use Tools\Refactoring\PHP\Support\ParameterTagLine;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ParameterTagValidator finds: adds an @param line, written from the parameter's declared type, for each
 * parameter a tagged doc comment leaves out, in the parameters' order. Takes no arguments.
 */
final class ParameterTagWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->addParameterTags(...),
        ];
    }

    /**
     * Adds the missing @param lines across the tree.
     */
    private function addParameterTags(CodebaseTree $tree): void
    {
        foreach ($tree->files(['@']) as $file) {
            foreach ($file->nodesOf(ClassMethod::class) as $method) {
                if (ParameterTagValidator::untaggedParameters($method) !== []) {
                    $this->addParameterTagsTo($file, $method);
                }
            }
        }
    }

    /**
     * Puts a line for each parameter the method's doc comment leaves out into it.
     */
    private function addParameterTagsTo(TreeFile $file, ClassMethod $method): void
    {
        if ($method->getDocComment() === null) {
            return;
        }

        foreach ($method->params as $parameter) {
            $name = ParameterTagValidator::nameOf($parameter);

            if (ParameterTagLine::hasLine($method, $name)) {
                continue;
            }

            $type = self::typeOf($parameter);
            $comment = ParameterTagLine::typed($method, $name, $type);

            $method->setDocComment(new Doc($comment));
        }

        $file->markChanged();
    }

    /**
     * The parameter's declared type as a doc comment writes it, or mixed when it declares none.
     */
    private static function typeOf(Param $parameter): string
    {
        if ($parameter->type === null) {
            return 'mixed';
        }

        return DocumentedType::of($parameter->type);
    }

    // ----------[ Tests ]----------

    /**
     * A tagged doc comment gets a line for each parameter it leaves out, in the parameters' order.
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
                        'Each parameter a tagged doc comment leaves out gets its line from its type, in order.',
                        new ParameterTagWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ParameterTags/Crate.php',
                        ],
                    ),
                ];
            }
        };
    }
}
