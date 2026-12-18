<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Wording\SharedPrefixNamesValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what SharedPrefixNamesTest finds: renames each parameter whose leading word its context already says inside
 * its method, every use of the variable and its @param line included. Named arguments at call sites are not changed:
 * PHPStan names any that still use the old name.
 */
final class SharedPrefixRenamer extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->dropSharedPrefixes(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function dropSharedPrefixes(CodebaseTree $tree): void
    {
        $faultsByFile = $this->faultsOf($tree);

        $faults = array_merge([], ...array_values($faultsByFile));
        $words = array_values(array_unique(array_map($this->oldNameOf(...), $faults)));

        if ($words === []) {
            return;
        }

        foreach ($tree->files($words) as $file) {
            foreach ($faultsByFile[$file->path] ?? [] as $fault) {
                $this->renameParameter($file, $fault);
            }
        }
    }

    /**
     * The faults of each file of the tree, by its path, judged as the rule judges the project.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, list<string>>
     */
    #[AllowsEveryFile('it compares the names of every class and method')]
    private function faultsOf(CodebaseTree $tree): array
    {
        $rule = new SharedPrefixNamesValidator();
        $facts = [];

        foreach ($tree->files() as $file) {
            $facts[$file->path] = $rule->collect(ParsedFile::fromCode($file->path, $file->committedCode()));
        }

        return $facts;
    }

    /**
     * @param  string  $fault
     * @return string
     */
    private function oldNameOf(string $fault): string
    {
        return explode("\t", $fault)[2];
    }

    /**
     * @param  TreeFile  $file
     * @param  string  $fault  "line<TAB>Class::method<TAB>$old<TAB>$new"
     */
    private function renameParameter(TreeFile $file, string $fault): void
    {
        [, $location, $old, $new] = explode("\t", $fault);
        [$class, $methodName] = explode('::', $location);
        $method = $this->methodOf($file, $class, $methodName);

        if ($method === null) {
            return;
        }

        $oldName = ltrim($old, '$');
        $newName = ltrim($new, '$');

        $variables = new NodeFinder()->findInstanceOf(
            [
                ...$method->getParams(),
                ...(array) $method->getStmts(),
            ],
            Variable::class,
        );

        foreach ($variables as $variable) {
            if ($variable->name === $oldName) {
                $variable->name = $newName;
            }
        }

        $this->renameInDocumentComment($method, $oldName, $newName);

        $file->markChanged();
    }

    /**
     * @param  TreeFile  $file
     * @param  string  $class
     * @param  string  $method
     * @return ClassMethod|null
     */
    private function methodOf(TreeFile $file, string $class, string $method): ClassMethod|null
    {
        foreach ($file->nodesOf(ClassLike::class) as $type) {
            if ($type->name?->toString() === $class) {
                return $type->getMethod($method);
            }
        }

        return null;
    }

    /**
     * @param  ClassMethod  $method
     * @param  string  $old
     * @param  string  $new
     * @return void
     */
    private function renameInDocumentComment(ClassMethod $method, string $old, string $new): void
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return;
        }

        $renamed = (string) preg_replace('/\$'.$old.'\b/', '$'.$new, $comment->getText());

        if ($renamed !== $comment->getText()) {
            $method->setDocComment(new Doc($renamed));
        }
    }

    // ----------[ Tests ]----------

    /**
     * A parameter whose leading word the class already says loses it, in its uses and in its @param line.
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
                        'The leading word goes from the parameter, its uses and its doc line.',
                        new SharedPrefixRenamer(),
                        [
                            'tests/Fixtures/RefactorTools/SharedPrefixNames/NoteLabeler.php',
                        ],
                    ),
                ];
            }
        };
    }
}
