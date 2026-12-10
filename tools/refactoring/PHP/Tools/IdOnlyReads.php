<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Comment\Doc;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\IdOnlyReadScan;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what IdOnlyQueriesTest finds: replaces a handler's read used only for its record's id with the command's id,
 * then, on a second run, deletes the resolver nothing reads; a locked one leaves #[Lock(<Resolver>::class)] on the class.
 */
final class IdOnlyReads extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->replaceReads(...),
            $this->dropUnreadResolvers(...),
        ];
    }

    /**
     * Replaces each read used only for its id with the command's id.
     */
    private function replaceReads(CodebaseTree $tree): void
    {
        foreach ($tree->files('CommandHandler') as $file) {
            $reads = IdOnlyReadScan::readsIn($file->statements);

            if ($reads === []) {
                continue;
            }

            foreach ($reads as $read) {
                self::replaceRead($read);
            }

            $file->markChanged();
        }
    }

    /**
     * @param  array{handler: string, method: Stmt\ClassMethod, read: Stmt\Expression, variable: string, uses: list<Expr\PropertyFetch>, id: string}  $read
     */
    private static function replaceRead(array $read): void
    {
        [$command, $property] = explode('->', ltrim($read['id'], '$'));

        foreach ($read['uses'] as $use) {
            $use->var = new Expr\Variable($command);
            $use->name = new Identifier($property);
        }

        $method = $read['method'];
        $method->stmts = array_values(array_filter($method->stmts ?? [], static fn (Stmt $each) => $each !== $read['read']));
    }

    /**
     * Drops the resolvers nothing reads any more, the ones the first step left unread included.
     */
    private function dropUnreadResolvers(CodebaseTree $tree): void
    {
        foreach ($tree->files('CommandHandler') as $file) {
            $this->dropUnread($file);
        }
    }

    private function dropUnread(TreeFile $file): void
    {
        $unreadList = IdOnlyReadScan::unreadIn($file->statements);

        foreach ($unreadList as $unread) {
            self::dropParameter($unread['class'], $unread['constructor'], $unread['parameter']);

            if ($unread['locked']) {
                $bound = $unread['id'] === '' ? "{$unread['name']}Id" : $unread['id'];
                self::lockClass($unread['class'], $unread['resolver'], $bound);
            }
        }

        if ($unreadList !== []) {
            $file->markChanged();
        }
    }

    /**
     * Removes the parameter and its doc line, or the whole constructor when the parameter is all it takes.
     */
    private static function dropParameter(Stmt\Class_ $class, Stmt\ClassMethod $constructor, Param $parameter): void
    {
        if (count($constructor->params) === 1) {
            $class->stmts = array_values(array_filter($class->stmts, static fn (Stmt $each) => $each !== $constructor));

            return;
        }

        $constructor->params = array_values(array_filter($constructor->params, static fn (Param $each) => $each !== $parameter));
        $comment = $constructor->getDocComment();
        $name = $parameter->var instanceof Expr\Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

        if ($comment === null || $name === '') {
            return;
        }

        $text = preg_replace('/\n[ \t]*\*[ \t]*@param[^\n]*\$'.$name.'\b[^\n]*/', '', $comment->getText());
        $constructor->setDocComment(new Doc((string) $text));
    }

    /**
     * Adds #[Lock(<Resolver>::class)] after the class's other attributes.
     */
    private static function lockClass(Stmt\Class_ $class, string $resolver, string $id): void
    {
        $model = substr($resolver, 0, -strlen('Resolver'));
        $arguments = [new Arg(new Expr\ClassConstFetch(new Name($resolver), new Identifier('class')))];

        if ($id !== lcfirst($model).'Id') {
            $arguments[] = new Arg(new String_($id));
        }

        $class->attrGroups[] = new AttributeGroup([new Attribute(new Name('Lock'), $arguments)]);
    }

    // ----------[ Tests ]----------

    /**
     * The tool on one handler at a time: a read used only for its id becomes the command's id and its resolver goes with
     * a class lock, an unread locked resolver goes with a class lock, and a read that changes its record stays.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a read used only for its id becomes the command id and its resolver goes with a class lock',
                        new IdOnlyReads(),
                        ['tests/Fixtures/RefactorTools/IdOnlyReads/HandOverNoteHandler.php'],
                    ),
                    new ToolFixtureCase(
                        'a resolver that was never read goes with a class lock',
                        new IdOnlyReads(),
                        ['tests/Fixtures/RefactorTools/IdOnlyReads/ForwardNoteHandler.php'],
                    ),
                    new ToolFixtureCase(
                        'a read that changes its record stays as written',
                        new IdOnlyReads(),
                        ['tests/Fixtures/RefactorTools/IdOnlyReads/RenameNoteHandler.php'],
                    ),
                ];
            }
        };
    }
}
