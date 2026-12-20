<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Steps;

use Override;
use PhpParser\Comment;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Drops every class import that no name and no comment of its file uses any more, in each file a step changed.
 */
final readonly class UnusedImportDropper implements RefactorStep
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function __invoke(CodebaseTree $tree): void
    {
        foreach ($tree->touchedFiles() as $file) {
            if (! $file->isTextRewritten()) {
                $this->dropUnusedIn($file);
            }
        }
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private function dropUnusedIn(TreeFile $file): void
    {
        $used = self::usedFirstSegments($file);
        $comments = self::commentTexts($file);

        foreach ($file->nodesOf(Use_::class) as $import) {
            if ($import->type !== Use_::TYPE_NORMAL) {
                continue;
            }

            $uses = array_filter(
                $import->uses,
                self::isUsed(?, $used, $comments),
            );

            $kept = array_values($uses);

            if (count($kept) === count($import->uses)) {
                continue;
            }

            $import->uses = $kept;

            $file->markChanged();

            if ($kept === []) {
                self::removeStatement($file, $import);
            }
        }
    }

    /**
     * The first part of every name the file writes outside its imports and its namespace, as written: the alias an
     * import gives.
     *
     * @param  TreeFile  $file
     * @return array<string, true>
     */
    private static function usedFirstSegments(TreeFile $file): array
    {
        $used = [];

        foreach ($file->nodesOf(Name::class) as $name) {
            if (self::isWrittenUse($name)) {
                $used[$name->getFirst()] = true;
            }
        }

        return $used;
    }

    /**
     * Whether the name uses a class: it is no import and no namespace the file declares.
     */
    private static function isWrittenUse(Name $name): bool
    {
        $parent = $name->getAttribute('parent');

        return ! $parent instanceof UseItem && ! $parent instanceof Namespace_;
    }

    /**
     * The text of every comment of the file, doc comments included, where a type may name an import.
     *
     * @param  TreeFile  $file
     * @return list<string>
     */
    private static function commentTexts(TreeFile $file): array
    {
        $texts = [];

        foreach ($file->find(static fn (Node $node) => $node->getComments() !== []) as $node) {
            array_push($texts, ...array_map(static fn (Comment $comment) => $comment->getText(), $node->getComments()));
        }

        return $texts;
    }

    /**
     * @param  UseItem  $item
     * @param  array<string, true>  $used
     * @param  list<string>  $comments
     * @return bool
     */
    private static function isUsed(UseItem $item, array $used, array $comments): bool
    {
        $alias = $item->getAlias()->toString();

        if (isset($used[$alias])) {
            return true;
        }

        return array_any($comments, self::holdsWord(?, $alias));
    }

    /**
     * Whether the text holds the word on its own, not as part of a longer name.
     */
    private static function holdsWord(string $text, string $word): bool
    {
        $offset = 0;

        while (($found = strpos($text, $word, $offset)) !== false) {
            $before = $found === 0 ? ' ' : $text[$found - 1];
            $after = $text[$found + strlen($word)] ?? ' ';

            if (! self::isNameSegment($before) && ! self::isNameSegment($after)) {
                return true;
            }

            $offset = $found + 1;
        }

        return false;
    }

    /**
     * @param  string  $character
     * @return bool
     */
    private static function isNameSegment(string $character): bool
    {
        return ctype_alnum($character) || $character === '_' || $character === '\\';
    }

    /**
     * Takes the empty import out of the statements that hold it: the file's own, or a namespace's. A namespace a step
     * replaced is no longer the import's parent attribute, so each namespace of the file is searched.
     */
    private static function removeStatement(TreeFile $file, Use_ $import): void
    {
        $isDifferent = static fn (Node $statement) => $statement !== $import;

        foreach ($file->nodesOf(Namespace_::class) as $namespace) {
            $namespace->stmts = array_values(array_filter($namespace->stmts, $isDifferent));
        }

        $file->statements = array_values(array_filter($file->statements, $isDifferent));
    }
}
