<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Turns each domain's handlers() into commands(): the method is renamed and each XHandler::class it lists becomes the
 * XCommand::class beside it, whose handler the bus finds by name. Takes no arguments.
 */
final class DomainCommandRegistrar extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->listCommands(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Rewrites every handlers() method of the tree.
     */
    private function listCommands(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(ClassMethod::class, 'handlers', static fn (ClassMethod $method): bool => $method->name->toString() === 'handlers') as [$file, $method]) {
            $method->name = new Identifier('commands');

            foreach ($file->find(static fn ($node): bool => $node instanceof ClassConstFetch) as $fetch) {
                if ($fetch instanceof ClassConstFetch && self::isInside($fetch, $method)) {
                    self::pointAtCommand($file, $fetch);
                }
            }

            $file->markChanged();
        }
    }

    /**
     * Makes XHandler::class the command beside it, XCommand::class.
     */
    private static function pointAtCommand(TreeFile $file, ClassConstFetch $fetch): void
    {
        if (! $fetch->class instanceof Name) {
            return;
        }

        $handler = $fetch->class->getAttribute('resolvedName', $fetch->class)->toString();

        if (! str_ends_with($handler, 'Handler')) {
            return;
        }

        $command = substr($handler, 0, -strlen('Handler')).'Command';

        $file->import($command);

        $fetch->class = new Name(ClassNameText::shortName($command));
    }

    /**
     * Whether the node stands inside the method.
     */
    private static function isInside(Node $node, ClassMethod $method): bool
    {
        $parent = $node->getAttribute('parent');

        while ($parent !== null && $parent !== $method) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent === $method;
    }

    // ----------[ Tests ]----------

    /**
     * A domain's handler list becomes its command list.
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
                        'A domain lists its commands instead of their handlers.',
                        new DomainCommandRegistrar(),
                        [
                            'tests/Fixtures/RefactorTools/DomainCommands/ShelvesDomain.php',
                        ],
                    ),
                ];
            }
        };
    }
}
