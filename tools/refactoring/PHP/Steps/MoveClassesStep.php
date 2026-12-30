<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Steps;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
use Tools\Refactoring\PHP\Support\PackageManifest;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves or renames classes on the shared tree: every name that points at a moved class, its imports, the strings,
 * comments and screen type imports that write it, the declaration, and its file's place by the PSR-4 map or, in an
 * extension, by its composer.json. Built with its moves, it is a step any tool lists: new MoveClassesStep($moves, $root).
 */
final readonly class MoveClassesStep implements RefactorStep
{
    /**
     * @param  array<string, string>  $moves  old full class name to new full class name
     * @param  string  $root
     * @param  array<string, string>  $namespaces
     */
    public function __construct(private array $moves, private string $root, private array $namespaces = []) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function __invoke(CodebaseTree $tree): void
    {
        $moves = $this->moves;
        $paths = $this->pathMoves($tree, $moves);
        $shortNames = array_values(array_unique(array_map(ClassNameText::shortName(...), array_keys($moves))));

        $renames = ClassRenamer::of($moves, $paths);

        $this->renameDeclarations($tree, $moves);

        foreach ($tree->files($shortNames) as $file) {
            $this->rewrite($tree, $file, $moves, $renames);
        }

        if ($tree->isPackage()) {
            $this->rewritePackage($tree, $moves, $renames);
        }

        foreach ($moves as $old => $new) {
            $this->moveDeclaration($tree, $old, $new);
        }

        new MoveTypeImportsStep($moves, $this->namespaces)($tree);
    }

    /**
     * Rewrites what else an extension holds that names a class: its generated PHP and its texts, such as a README.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, string>  $moves
     * @param  ClassRenamer  $renames
     */
    private function rewritePackage(CodebaseTree $tree, array $moves, ClassRenamer $renames): void
    {
        foreach ($tree->generatedFiles() as $file) {
            $this->rewrite($tree, $file, $moves, $renames);
        }

        foreach ($tree->packageTextFiles() as $file) {
            if (! $file->isDeleted()) {
                $file->rewriteText($renames->renamedText($file->committedCode()));
            }
        }
    }

    /**
     * Gives each moved declaration its new short name before any name is rewritten, so each file knows which short names
     * its own classes take.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, string>  $moves
     */
    private function renameDeclarations(CodebaseTree $tree, array $moves): void
    {
        foreach ($moves as $old => $new) {
            $declaration = $tree->classDeclaration($old);

            if ($declaration !== null) {
                $declaration->name = new Identifier(ClassNameText::shortName($new));
            }
        }
    }

    /**
     * Each moved class's file, relative to the root, to its new place.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, string>  $moves
     * @return array<string, string>
     */
    private function pathMoves(CodebaseTree $tree, array $moves): array
    {
        $paths = [];

        foreach ($moves as $old => $new) {
            $paths[$this->relative($tree, $this->pathOf($tree, $old))] = $this->relative($tree, $this->pathOf($tree, $new));
        }

        return $paths;
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  array<string, string>  $moves
     * @param  ClassRenamer  $renames
     */
    private function rewrite(CodebaseTree $tree, TreeFile $file, array $moves, ClassRenamer $renames): void
    {
        $writtenNamespace = $file->namespaceName();
        $namespace = self::namespaceAfterMoves($file, $moves);
        $shortRenames = $this->renameImports($tree, $file, $moves);
        $imported = $file->imports();

        foreach ($file->nodesOf(Name::class) as $name) {
            $this->renameName($file, $name, $moves, $shortRenames, $namespace);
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
            $this->renameComments($file, $node, $moves, $renames, $shortRenames, $imported, $writtenNamespace);
        }
    }

    /**
     * The namespace the file stands in once the classes move: the new namespace of a moved class it declares, else the
     * one it has; none for the global namespace.
     *
     * @param  TreeFile  $file
     * @param  array<string, string>  $moves
     * @return Option<string>
     */
    private static function namespaceAfterMoves(TreeFile $file, array $moves): Option
    {
        foreach ($file->nodesOf(ClassLike::class) as $declared) {
            if ($declared->namespacedName === null) {
                continue;
            }

            $new = $moves[$declared->namespacedName->toString()] ?? null;

            if ($new !== null) {
                return Option::fromValue(ClassNameText::namespaceOf($new));
            }
        }

        return $file->namespaceName();
    }

    /**
     * Points each import of a moved class at its new name, and answers the short names a moved import now gives.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  array<string, string>  $moves
     * @return array<string, string> old short name, lowercase, to new short name
     */
    private function renameImports(CodebaseTree $tree, TreeFile $file, array $moves): array
    {
        $shortRenames = [];

        foreach ($file->nodesOf(UseItem::class) as $item) {
            $full = $item->name->toString();
            $new = $moves[$full] ?? null;

            if ($new === null) {
                foreach (self::movedNamespace($tree, $full, $moves) as $moved) {
                    $file->markChanged();

                    if ($item->alias === null) {
                        $shortRenames[strtolower(ClassNameText::shortName($full))] = ClassNameText::shortName($moved);
                    }

                    $item->name = new Name($moved, $item->name->getAttributes());
                }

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
     * The namespace an imported namespace becomes: every class declared under it moves, and all to the same one; none
     * for a name that is no such namespace.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $namespace
     * @param  array<string, string>  $moves
     * @return Option<string>
     */
    private static function movedNamespace(CodebaseTree $tree, string $namespace, array $moves): Option
    {
        $targets = [];

        foreach ($moves as $old => $new) {
            if (! str_starts_with($old, "{$namespace}\\")) {
                continue;
            }

            $below = substr($old, strlen($namespace));

            if (! str_ends_with($new, $below)) {
                return new None();
            }

            $targets[substr($new, 0, -strlen($below))] = true;
        }

        if (count($targets) !== 1) {
            return new None();
        }

        foreach ($tree->nodesOf(ClassLike::class, $namespace) as [, $declared]) {
            $name = $declared->namespacedName?->toString() ?? '';

            if (str_starts_with($name, "{$namespace}\\") && ! isset($moves[$name])) {
                return new None();
            }
        }

        return new Some((string) array_key_first($targets));
    }

    /**
     * @param  TreeFile  $file
     * @param  Name  $name
     * @param  array<string, string>  $moves
     * @param  array<string, string>  $shortRenames
     * @param  Option<string>  $namespace
     */
    private function renameName(TreeFile $file, Name $name, array $moves, array $shortRenames, Option $namespace = new None()): void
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
            self::rewriteName($name, $new);

            return;
        }

        $first = strtolower($name->getFirst());
        $written = $shortRenames[$first] ?? $name->getFirst();
        $imported = $file->imports()[strtolower($name->isQualified() ? $written : $first)] ?? null;

        if ($name->isQualified() && $imported !== null && str_starts_with($new, "{$imported}\\")) {
            $qualified = $written.substr($new, strlen($imported));

            self::rewriteName($name, $qualified);

            return;
        }

        if (! $name->isQualified() && $imported !== null) {
            $short = $shortRenames[$first] ?? $name->getFirst();

            self::rewriteName($name, $short);

            return;
        }

        $newNamespace = Option::fromValue(ClassNameText::namespaceOf($new));
        $isNeighbour = $newNamespace->isSameAs($namespace);

        foreach ($namespace as $current) {
            if ($name->isQualified() && $imported === null && str_starts_with($new, "{$current}\\")) {
                self::rewriteName($name, substr($new, strlen($current) + 1));

                return;
            }
        }

        if (! $isNeighbour && NamespacePrefix::isShortNameTaken($file, $new)) {
            foreach (self::writtenThroughNamespace($file, $new) as $written) {
                self::rewriteName($name, $written);

                return;
            }
        }

        if (! $isNeighbour) {
            $file->import($new);
        }

        $short = ClassNameText::shortName($new);

        self::rewriteName($name, $short);
    }

    /**
     * Writes the name as spelled; a Name refuses an empty one.
     */
    private static function rewriteName(Name $name, string $written): void
    {
        $name->name = new Name($written)->toString();
    }

    /**
     * Whether the moved class's new short name already stands for a class other than the one it moves from.
     */
    private static function isTakenByAnother(TreeFile $file, string $new, string $old): bool
    {
        $short = strtolower(ClassNameText::shortName($new));

        foreach ($file->nodesOf(ClassLike::class) as $declared) {
            if ($declared->name !== null && strtolower($declared->name->toString()) === $short) {
                return true;
            }
        }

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
        $prefix = NamespacePrefix::of($file, $parent)->getOrElse([]);

        if ($prefix === []) {
            return [];
        }

        if (NamespacePrefix::isOutsideFileNamespace($file, $parent)) {
            $file->import(NamespacePrefix::importedNamespaceOf($parent, $prefix));
        }

        $pieces = [...$prefix, ClassNameText::shortName($class)];

        return [implode('\\', $pieces)];
    }

    /**
     * @param  TreeFile  $file
     * @param  Node  $node
     * @param  array<string, string>  $moves
     * @param  ClassRenamer  $renames
     * @param  array<string, string>  $shortRenames
     * @param  array<string, string>  $imported
     * @param  Option<string>  $namespace  the one the comments were written in, before the file moves
     */
    private function renameComments(
        TreeFile $file,
        Node $node,
        array $moves,
        ClassRenamer $renames,
        array $shortRenames,
        array $imported,
        Option $namespace = new None(),
    ): void {
        $comments = $node->getComments();
        $renamed = [];

        foreach ($comments as $comment) {
            $text = $renames->renamedText($comment->getText());
            $text = ClassNameText::renamedBareNames($text, $shortRenames, $moves, $imported, $namespace);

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
        $location = [$comment->getStartLine(), $comment->getStartFilePos(), $comment->getStartTokenPos()];

        if ($comment instanceof Doc) {
            return new Doc($text, ...$location);
        }

        return new Comment($text, ...$location);
    }

    /**
     * Renames the declaration, gives it its new namespace, and moves its file by the PSR-4 map. A class that is gone
     * while its new name is declared already needs no move: only the names that point at it change.
     */
    private function moveDeclaration(CodebaseTree $tree, string $old, string $new): void
    {
        $declaration = $tree->classDeclaration($old);
        $file = $tree->declaringFileOf($old);
        $isReplaced = $declaration === null && $tree->classDeclaration($new) !== null;

        if ($isReplaced) {
            return;
        }

        if ($declaration === null || $file === null) {
            throw ClassMoveRefused::notInCodebase($old);
        }

        self::freeShortName($file, $new);

        $namespace = $file->namespaceNode();
        $oldNamespace = $file->namespaceName();
        $newNamespace = ClassNameText::namespaceOf($new);
        $keepsNamespace = $oldNamespace->isSameAs(new Some($newNamespace));

        if ($namespace !== null && ! $keepsNamespace) {
            $this->importOldNeighbours($file, $old, $oldNamespace);

            foreach ($oldNamespace as $left) {
                $this->importDocumentNeighbours($tree, $file, $left, $old);
            }

            $namespace->name = new Name($newNamespace);
        }

        $file->moveTo($this->pathOf($tree, $new));
    }

    /**
     * Writes a class the file imports under the moved class's new short name through its namespace instead, as a file
     * cannot declare a name it imports.
     */
    private static function freeShortName(TreeFile $file, string $new): void
    {
        foreach ($file->nodesOf(UseItem::class) as $item) {
            $imported = $item->name->toString();

            $isTaken = $item->alias === null && $imported !== $new
                && strcasecmp(ClassNameText::shortName($imported), ClassNameText::shortName($new)) === 0;

            foreach ($isTaken ? self::writtenThroughNamespace($file, $imported) : [] as $written) {
                NamespacePrefix::removeImport($file, $item);

                foreach ($file->nodesOf(Name::class) as $name) {
                    if (! $name->isQualified() && CodebaseTree::resolvedNameOf($name) === $imported) {
                        self::rewriteName($name, $written);
                    }
                }
            }
        }
    }

    /**
     * Imports each class that stays in the old namespace and that the moved file names without a namespace, as it no
     * longer sits beside them.
     *
     * @param  TreeFile  $file
     * @param  string  $moved
     * @param  Option<string>  $oldNamespace  none for the global namespace
     * @return void
     */
    private function importOldNeighbours(TreeFile $file, string $moved, Option $oldNamespace = new None()): void
    {
        foreach ($file->nodesOf(Name::class) as $name) {
            $resolved = CodebaseTree::resolvedNameOf($name);
            $resolvedNamespace = Option::fromValue(ClassNameText::namespaceOf($resolved));

            $isNeighbour = ! $name->isQualified() && ! $name->isFullyQualified() && ! $name->isSpecialClassName()
                && $resolvedNamespace->isSameAs($oldNamespace) && $this->staysBehind($resolved, $moved);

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
     * Where a class's file lives, or would live, by the PSR-4 map: the longest prefix that names it.
     */
    private function pathOf(CodebaseTree $tree, string $class): string
    {
        if ($tree->isPackage()) {
            $path = PackageManifest::of($tree)->pathOf($class)->getOrThrow(ClassMoveRefused::noPackageLocation($class));

            return "{$tree->root()}/{$path}";
        }

        $longest = 0;
        $best = new None();

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            foreach ($loader->getPrefixesPsr4() as $prefix => $folders) {
                if (str_starts_with($class, $prefix) && strlen($prefix) > $longest) {
                    $longest = strlen($prefix);
                    $best = new Some([$prefix, self::normalised($folders[0])]);
                }
            }
        }

        [$found, $folder] = $best->getOrThrow(ClassMoveRefused::noLocation($class));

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
            } elseif ($segment !== '.' && Option::fromValue($segment)->isDefined()) {
                $segments[] = $segment;
            }
        }

        return '/'.implode('/', $segments);
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $path
     * @return string
     */
    private function relative(CodebaseTree $tree, string $path): string
    {
        $root = $tree->isPackage() ? $tree->root() : $this->root;

        if (str_starts_with($path, "{$root}/")) {
            return substr($path, strlen($root) + 1);
        }

        return $path;
    }
}
