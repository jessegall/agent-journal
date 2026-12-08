<?php

declare(strict_types=1);

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Support\IdOnlyReadScan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Replaces a handler's read used only for its record's id with the command's id, then, on a second run, deletes the
 * resolver nothing reads; a locked one leaves #[Lock(<Resolver>::class)] on the class.
 *
 *   php tools/refactoring/id-only-reads.php [--apply] app domain
 */

require __DIR__.'/../../vendor/autoload.php';

final class IdOnlyReadFixer extends RefactoringTool
{
    /**
     * @return list<SourceEdit>
     */
    protected function editsOf(ParsedFile $file): array
    {
        $edits = [];

        foreach (IdOnlyReadScan::readsIn($file) as $read) {
            $edits[] = SourceEdit::removingMember($file->code, $read['read']);

            foreach ($read['uses'] as $use) {
                $edits[] = SourceEdit::replacing($use, $read['id']);
            }
        }

        if ($edits !== []) {
            return $edits;
        }

        foreach (IdOnlyReadScan::unreadIn($file) as $unread) {
            $edits = [
                ...$edits,
                ...self::unreadEditsOf($file, $unread),
            ];
        }

        return $edits;
    }

    /**
     * The parameter's lines and its doc line go; a locked one leaves its lock on the class.
     *
     * @param  array{name: string, parameter: Node\Param, constructor: Stmt\ClassMethod, class: Stmt\Class_, resolver: string, locked: bool, id: string}  $unread
     * @return list<SourceEdit>
     */
    private static function unreadEditsOf(ParsedFile $file, array $unread): array
    {
        $edits = self::removalOf($file, $unread['constructor'], $unread['parameter']);

        if ($unread['locked']) {
            $bound = $unread['id'] === '' ? "{$unread['name']}Id" : $unread['id'];
            $edits[] = self::classLockOf($unread['class'], $unread['resolver'], $bound);
        }

        return $edits;
    }

    /**
     * The parameter's lines and its doc line, or the whole constructor when the parameter is all it takes.
     *
     * @return list<SourceEdit>
     */
    private static function removalOf(ParsedFile $file, Stmt\ClassMethod $constructor, Node\Param $parameter): array
    {
        if (count($constructor->params) === 1) {
            return [SourceEdit::removingMember($file->code, $constructor)];
        }

        $edits = [SourceEdit::removingLinesOf($file->code, $parameter)];
        $commentLine = self::commentLineOf($file, $constructor, $parameter);

        if ($commentLine === null) {
            return $edits;
        }

        return [
            ...$edits,
            $commentLine,
        ];
    }

    /**
     * The constructor doc comment's @param line for the parameter, or null when it has none.
     */
    private static function commentLineOf(ParsedFile $file, Stmt\ClassMethod $constructor, Node\Param $parameter): SourceEdit|null
    {
        $comment = $constructor->getDocComment();
        $name = $parameter->var instanceof Expr\Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

        if ($comment === null || $name === '') {
            return null;
        }

        $matched = preg_match('/\n[ \t]*\*[ \t]*@param[^\n]*\$'.$name.'\b[^\n]*/', $comment->getText(), $match, PREG_OFFSET_CAPTURE);

        if ($matched !== 1) {
            return null;
        }

        $start = $comment->getStartFilePos() + $match[0][1];

        return SourceEdit::between($start, $start + strlen($match[0][0]), '');
    }

    /**
     * #[Lock(<Resolver>::class)] on its own line above the class keyword, after the class's other attributes.
     */
    private static function classLockOf(Stmt\Class_ $class, string $resolver, string $id): SourceEdit
    {
        $model = substr($resolver, 0, -strlen('Resolver'));
        $usualId = lcfirst($model).'Id';
        $named = $id === $usualId ? '' : ", '{$id}'";
        $groups = $class->attrGroups;
        $position = $groups === [] ? $class->getStartFilePos() : end($groups)->getEndFilePos() + 2;

        return SourceEdit::inserting($position, "#[Lock({$resolver}::class{$named})]\n");
    }
}

exit(new IdOnlyReadFixer()->run($_SERVER['argv'] ?? []));
