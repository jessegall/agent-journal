<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Options\Option;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ApiOrFailRead;
use Tests\Architecture\Support\ApiOrFailReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ApiOrFailValidator finds: writes the read's OrFail sibling in the API, the same query ended by
 * firstOrFail(), and calls it in place of the refused read. A read that is more than one query ended by option() is
 * listed. Run as php tools/refactor api-or-fails [--apply].
 */
final class ApiOrFailWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a read.
     */
    private const array MENTIONS = [
        '->getOrThrow(',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeSiblings(...),
        ];
    }

    /**
     * Writes each missing sibling and calls it.
     */
    private function writeSiblings(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (ApiOrFailReader::readsIn($class) as $read) {
                    self::writeSibling($tree, $file, $read);
                }
            }
        }
    }

    /**
     * Writes the sibling when the API lacks it and replaces the refused read with a call to it; lists what it leaves.
     */
    private static function writeSibling(CodebaseTree $tree, TreeFile $file, ApiOrFailRead $read): void
    {
        $api = $tree->classDeclaration($read->apiClass);
        $method = $api instanceof Class_ ? $api->getMethod($read->method) : null;
        $sibling = $api instanceof Class_ ? $api->getMethod($read->siblingName()) : null;

        if ($sibling === null && $method !== null) {
            $sibling = self::siblingOf($method, $read->siblingName());

            if ($sibling !== null) {
                $position = (int) array_search($method, $api->stmts, true);

                array_splice($api->stmts, $position + 1, 0, [$sibling]);

                $tree->declaringFileOf($read->apiClass)?->markChanged();
            }
        }

        if ($sibling === null) {
            fwrite(STDERR, "by hand: {$file->path}:{$read->call->getStartLine()}: {$read->apiClass}::{$read->method} is more than one query ended by option()\n");

            return;
        }

        $file->replace($read->call, new MethodCall($read->read->var, $read->siblingName(), $read->read->args));
    }

    /**
     * The sibling of a read whose body is one query ended by option(), the same query ended by firstOrFail(); none
     * for any other read.
     */
    private static function siblingOf(ClassMethod $method, string $name): ClassMethod|null
    {
        $only = count($method->stmts ?? []) === 1 ? $method->stmts[0] : null;
        $query = $only instanceof Return_ ? $only->expr : null;
        $model = self::optionTypeOf($method);
        $isOptionQuery = $query instanceof MethodCall && $query->name instanceof Identifier && $query->name->toString() === 'option';

        if (! $isOptionQuery || $model === null) {
            return null;
        }

        $sibling = new ClassMethod(new Identifier($name), [
            'flags' => Modifiers::PUBLIC,
            'params' => $method->params,
            'returnType' => new Name($model),
            'stmts' => [
                new Return_(new MethodCall($query->var, 'firstOrFail')),
            ],
        ]);

        $sibling->setDocComment(new Doc("/**\n     * The record {$method->name}() finds; refused as not found when there is none.\n     */"));

        return $sibling;
    }

    /**
     * The class the read's doc comment says its Option holds, as written; none without one.
     */
    private static function optionTypeOf(ClassMethod $method): string|null
    {
        $document = $method->getDocComment();

        if ($document === null) {
            return null;
        }

        $text = $document->getText();
        $start = strpos($text, '@return Option<');

        if ($start === false) {
            return null;
        }

        $from = $start + strlen('@return Option<');
        $end = strpos($text, '>', $from);

        if ($end === false) {
            return null;
        }

        $type = substr($text, $from, $end - $from);
        $isClassName = Option::fromValue($type)->isDefined() && ctype_upper($type[0]) && strpbrk($type, ' |,<') === false;

        if ($isClassName) {
            return $type;
        }

        return null;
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
                        'an API read refused only as missing gets its OrFail sibling and calls it',
                        new ApiOrFailWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ApiOrFails/LampsApi.php',
                            'tests/Fixtures/RefactorTools/ApiOrFails/Switchboard.php',
                        ],
                    ),
                ];
            }
        };
    }
}
