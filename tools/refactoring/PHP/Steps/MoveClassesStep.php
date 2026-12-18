<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Steps;

use Composer\Autoload\ClassLoader;
use Override;
use PhpParser\Comment;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\UseItem;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\ClassRenamer;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\ClassMoveRefused;
use Tools\Refactoring\PHP\Support\NamespacePrefix;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves or renames classes on the shared tree: every name that points at a moved class, its imports, the strings and
 * comments that write it, the declaration's name and namespace, and its file's place by the project's PSR-4 map. Built
 * with its moves, it is a step any tool lists: new MoveClassesStep($moves, $root).
 */
final readonly class MoveClassesStep implements RefactorStep
{
    /**
     * @param  array<string, string>  $moves  old full class name to new full class name
     * @param  string  $root
     */
    public function __construct(private array $moves, private string $root) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function __invoke(CodebaseTree $tree): void
    {
        $moves = $this->moves;
        $paths = $this->pathMoves($moves);
        $shortNames = array_values(array_unique(array_map(ClassNameText::shortName(...), array_keys($moves))));

        $renames = ClassRenamer::of($moves, $paths);

        foreach ($tree->files($shortNames) as $file) {
            $this->rewrite($file, $moves, $renames);
        }

        foreach ($moves as $old => $new) {
            $this->moveDeclaration($tree, $old, $new);
        }
    }

    /**
     * Each moved class's file, relative to the root, to its new place.
     *
     * @param  array<string, string>  $moves
     * @return array<string, string>
     */
    private function pathMoves(array $moves): array
    {
        $paths = [];

        foreach ($moves as $old => $new) {
            $paths[$this->relative($this->pathOf($old))] = $this->relative($this->pathOf($new));
        }

        return $paths;
    }

    /**
     * @param  TreeFile  $file
     * @param  array<string, string>  $moves
     * @param  ClassRenamer  $renames
     */
    private function rewrite(TreeFile $file, array $moves, ClassRenamer $renames): void
    {
        $namespace = self::namespaceAfterMoves($file, $moves);
        $shortRenames = $this->renameImports($file, $moves);
        $imported = $file->imports();

        foreach ($file->nodesOf(Name::class) as $name) {
            $this->renameName($file, $name, $moves, $namespace, $shortRenames);
        }

        foreach ($file->nodesOf(String_::class) as $string) {
            $renamed = $renames->renamedText($string->value);

            if ($renamed !== $string->value) {
                $string->value = $renamed;

                $string->setAttribute('rawValue', null);

                $file->markChanged();
            }
        }

        foreach ($file->find(static fn (Node $node) => $node->getComments() !== []) as $node) {
            $this->renameComments($file, $node, $moves, $renames, $shortRenames, $namespace, $imported);
        }
    }

    /**
     * The namespace the file stands in once the classes move: the new namespace of a moved class it declares, else the
     * one it has.
     *
     * @param  TreeFile  $file
     * @param  array<string, string>  $moves
     * @return string
     */
    private static function namespaceAfterMoves(TreeFile $file, array $moves): string
    {
        foreach ($file->nodesOf(ClassLike::class) as $declared) {
            $new = $moves[$declared->namespacedName?->toString() ?? ''] ?? null;

            if ($new !== null) {
                return ClassNameText::namespaceOf($new);
            }
        }

        return $file->namespaceNode()?->name?->toString() ?? '';
    }

    /**
     * Points each import of a moved class at its new name, and answers the short names a moved import now gives.
     *
     * @param  TreeFile  $file
     * @param  array<string, string>  $moves
     * @return array<string, string> old short name, lowercase, to new short name
     */
    private function renameImports(TreeFile $file, array $moves): array
    {
        $shortRenames = [];

        foreach ($file->nodesOf(UseItem::class) as $item) {
            $full = $item->name->toString();
            $new = $moves[$full] ?? null;

            if ($new === null) {
                continue;
            }

            $oldShort = ClassNameText::shortName($full);
            $newShort = ClassNameText::shortName($new);

            $file->markChanged();

            if ($item->alias === null && self::isTakenByAnother($file, $new, $full)) {
                foreach (self::writtenThroughNamespace($file, $new) as $written) {
                    NamespacePrefix::removeImport($file, $item);

                    $shortRenames[strtolower($oldShort)] = $written;

                    continue 2;
                }
            }

            if ($item->alias === null && $oldShort !== $newShort) {
                $shortRenames[strtolower($oldShort)] = $newShort;
            }

            $item->name = new Name($new, $item->name->getAttributes());
        }

        return $shortRenames;
    }

    /**
     * @param  TreeFile  $file
     * @param  Name  $name
     * @param  array<string, string>  $moves
     * @param  string  $namespace
     * @param  array<string, string>  $shortRenames
     */
    private function renameName(TreeFile $file, Name $name, array $moves, string $namespace, array $shortRenames): void
    {
        if ($name->getAttribute('parent') instanceof UseItem) {
            return;
        }

        $new = $moves[CodebaseTree::resolvedNameOf($name)] ?? null;

        if ($new === null) {
            return;
        }

        $file->markChanged();

        if ($name instanceof FullyQualified) {
            self::rewriteName($file, $name, $new);

            return;
        }

        $first = strtolower($name->getFirst());
        $imported = $file->imports()[$first] ?? null;

        if ($name->isQualified() && $imported !== null && str_starts_with($new, "{$imported}\\")) {
            $qualified = $name->getFirst().substr($new, strlen($imported));

            self::rewriteName($file, $name, $qualified);

            return;
        }

        if (! $name->isQualified() && $imported !== null) {
            $short = $shortRenames[$first] ?? $name->getFirst();

            self::rewriteName($file, $name, $short);

            return;
        }

        if (ClassNameText::namespaceOf($new) !== $namespace && NamespacePrefix::isShortNameTaken($file, $new)) {
            foreach (self::writtenThroughNamespace($file, $new) as $written) {
                self::rewriteName($file, $name, $written);

                return;
            }
        }

        if (ClassNameText::namespaceOf($new) !== $namespace) {
            $file->import($new);
        }

        $short = ClassNameText::shortName($new);

        self::rewriteName($file, $name, $short);
    }

    /**
     * Puts a name of the same kind, spelled as written and with the old one's attributes, in place of the name.
     */
    private static function rewriteName(TreeFile $file, Name $name, string $written): void
    {
        $file->replace($name, new ($name::class)($written, $name->getAttributes()));
    }

    /**
     * Whether the moved class's new short name already stands for a class other than the one it moves from.
     */
    private static function isTakenByAnother(TreeFile $file, string $new, string $old): bool
    {
        $short = strtolower(ClassNameText::shortName($new));
        $taken = $file->imports()[$short] ?? null;

        return $taken !== null && $taken !== $old && $taken !== $new;
    }

    /**
     * The class written through the shortest free ending of its namespace, with that namespace imported; none when
     * every ending is taken.
     *
     * @param  TreeFile  $file
     * @param  string  $class
     * @return list<non-empty-string>
     */
    private static function writtenThroughNamespace(TreeFile $file, string $class): array
    {
        $parent = ClassNameText::namespaceOf($class);
        $prefix = NamespacePrefix::of($file, $parent);

        if ($prefix === null || $prefix === '') {
            return [];
        }

        if (NamespacePrefix::isOutsideFileNamespace($file, $parent)) {
            $file->import(NamespacePrefix::importedNamespaceOf($parent, $prefix));
        }

        return [
            $prefix.'\\'.ClassNameText::shortName($class),
        ];
    }

    /**
     * @param  TreeFile  $file
     * @param  Node  $node
     * @param  array<string, string>  $moves
     * @param  ClassRenamer  $renames
     * @param  array<string, string>  $shortRenames
     * @param  string  $namespace
     * @param  array<string, string>  $imported
     */
    private function renameComments(
        TreeFile $file,
        Node $node,
        array $moves,
        ClassRenamer $renames,
        array $shortRenames,
        string $namespace,
        array $imported,
    ): void {
        $comments = $node->getComments();
        $renamed = [];

        foreach ($comments as $comment) {
            $text = $renames->renamedText($comment->getText());
            $text = ClassNameText::renamedBareNames($text, $shortRenames, $moves, $namespace, $imported);

            $renamed[] = $text === $comment->getText() ? $comment : self::commentLike($comment, $text);
        }

        if ($renamed === $comments) {
            return;
        }

        $node->setAttribute('comments', $renamed);

        $file->markChanged();
    }

    /**
     * @param  Comment  $comment
     * @param  string  $text
     * @return Comment
     */
    private static function commentLike(Comment $comment, string $text): Comment
    {
        $location = [
            $comment->getStartLine(),
            $comment->getStartFilePos(),
            $comment->getStartTokenPos(),
        ];

        if ($comment instanceof Doc) {
            return new Doc($text, ...$location);
        }

        return new Comment($text, ...$location);
    }

    /**
     * Renames the declaration, gives it its new namespace, and moves its file by the PSR-4 map.
     */
    private function moveDeclaration(CodebaseTree $tree, string $old, string $new): void
    {
        $declaration = $tree->classDeclaration($old);
        $file = $tree->declaringFileOf($old);

        if ($declaration === null || $file === null) {
            throw ClassMoveRefused::notInCodebase($old);
        }

        $declaration->name = new Identifier(ClassNameText::shortName($new));

        $namespace = $file->namespaceNode();
        $newNamespace = ClassNameText::namespaceOf($new);

        if ($namespace !== null && $namespace->name?->toString() !== $newNamespace) {
            $this->importOldNeighbours($file, $namespace->name?->toString() ?? '', $old);
            $this->importDocumentNeighbours($tree, $file, $namespace->name?->toString() ?? '', $old);

            $namespace->name = new Name($newNamespace);
        }

        $file->moveTo($this->pathOf($new));
    }

    /**
     * Imports each class that stays in the old namespace and that the moved file names without a namespace, as it no
     * longer sits beside them.
     */
    private function importOldNeighbours(TreeFile $file, string $oldNamespace, string $moved): void
    {
        foreach ($file->nodesOf(Name::class) as $name) {
            $resolved = CodebaseTree::resolvedNameOf($name);

            $isNeighbour = ! $name->isQualified() && ! $name->isFullyQualified() && ! $name->isSpecialClassName()
                && ClassNameText::namespaceOf($resolved) === $oldNamespace && $this->staysBehind($resolved, $moved);

            if ($isNeighbour && ! $name->getAttribute('parent') instanceof UseItem) {
                $file->import($resolved);
            }
        }
    }

    /**
     * Imports each class that stays in the old namespace and that the moved file names only in a doc comment, such as a
     * type in an extends or return tag, as it no longer sits beside them.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  string  $oldNamespace
     * @param  string  $moved
     * @return void
     */
    private function importDocumentNeighbours(CodebaseTree $tree, TreeFile $file, string $oldNamespace, string $moved): void
    {
        $words = [];

        foreach ($file->find(static fn (Node $node): bool => $node->getDocComment() !== null) as $node) {
            preg_match_all('/@[\w-]+\s+([^\n]*)/', (string) $node->getDocComment()?->getText(), $tags);

            foreach ($tags[1] as $tag) {
                preg_match_all('/(?<![\\\w$])([A-Z][A-Za-z0-9_]*)\b/', $tag, $names);

                array_push($words, ...$names[1]);
            }
        }

        foreach (array_unique($words) as $word) {
            $class = "{$oldNamespace}\\{$word}";

            if ($this->staysBehind($class, $moved) && $tree->classDeclaration($class) !== null) {
                $file->import($class);
            }
        }
    }

    /**
     * Whether the class keeps its name while the moved class leaves; a neighbour that moves too is imported by its new
     * name already.
     */
    private function staysBehind(string $class, string $moved): bool
    {
        return $class !== $moved && ! isset($this->moves[$class]);
    }

    /**
     * Where a class's file lives, or would live, by the project's PSR-4 map: the longest prefix that names it.
     */
    private function pathOf(string $class): string
    {
        $found = '';
        $folder = '';

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            foreach ($loader->getPrefixesPsr4() as $prefix => $folders) {
                if (str_starts_with($class, $prefix) && strlen($prefix) > strlen($found)) {
                    $found = $prefix;
                    $folder = self::normalised($folders[0]);
                }
            }
        }

        if ($found === '') {
            throw ClassMoveRefused::noLocation($class);
        }

        $rest = str_replace('\\', '/', substr($class, strlen($found)));

        return "{$folder}/{$rest}.php";
    }

    /**
     * The path with its . and .. parts worked out, also for a folder that does not exist yet.
     */
    private static function normalised(string $path): string
    {
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '.' && $segment !== '') {
                $segments[] = $segment;
            }
        }

        return '/'.implode('/', $segments);
    }

    /**
     * @param  string  $path
     * @return string
     */
    private function relative(string $path): string
    {
        if (str_starts_with($path, $this->root.'/')) {
            return substr($path, strlen($this->root) + 1);
        }

        return $path;
    }
}
