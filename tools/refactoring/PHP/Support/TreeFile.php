<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use PhpParser\Lexer\Emulative;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;
use PhpParser\PhpVersion;
use PhpParser\PrettyPrinter\Standard;
use Tools\Refactoring\PHP\Support\Exceptions\FileNotThere;
use Tools\Refactoring\PHP\Support\Exceptions\TreeChangedAfterRewrite;

/**
 * One PHP file of the codebase as the refactor tools see it: the code that was read, its one original parse, and the
 * working tree the steps change. The working tree is a clone of the original, so the printer keeps
 * every untouched part exactly as it was written.
 */
final class TreeFile
{
    /**
     * The path the file was read from; differs from the path when a step moved the file.
     */
    public readonly string $readPath;

    /**
     * The code the file was read with; for a file a step added, the code a step wrote for it. Refused for a file that
     * is not there and that no step wrote.
     */
    public string $code {
        get => $this->readCode->orElse($this->committedCode)->getOrCall($this->refuseMissingCode(...));
    }

    /**
     * The code as the last commit printed it, waiting to be written; none before the first commit.
     *
     * @var Option<string>
     */
    private Option $committedCode;

    /**
     * The code of the last commit, which a dropped change goes back to; none before the first commit.
     *
     * @var Option<string>
     */
    private Option $codeOfLastCommit;

    private bool $isChanged = false;

    private bool $isTextRewritten = false;

    private bool $isDeleted = false;

    private Closure|null $onTouched = null;

    /**
     * @param  string  $path
     * @param  list<Stmt>  $original  the statements as parsed, empty for a file a step added
     * @param  list<Stmt>  $statements  the working tree the steps change
     * @param  Option<string>  $readCode  the code as it was read; none for a file that was not there
     */
    public function __construct(
        public string $path,
        private readonly array $original,
        public array $statements,
        private readonly Option $readCode = new None(),
    ) {
        $this->readPath = $path;
        $this->committedCode = new None();
        $this->codeOfLastCommit = new None();
    }

    /**
     * Every node of the class in the file's working tree.
     *
     * @template T of Node
     *
     * @param  class-string<T>  $class
     * @return list<T>
     */
    public function nodesOf(string $class): array
    {
        $nodes = new NodeFinder()->findInstanceOf($this->statements, $class);

        return array_values($nodes);
    }

    /**
     * Every node of the file's working tree the test holds for.
     *
     * @param  callable(Node): bool  $test
     * @return list<Node>
     */
    public function find(callable $test): array
    {
        $nodes = new NodeFinder()->find($this->statements, $test);

        return array_values($nodes);
    }

    /**
     * Every node of the class in the file's working tree that the test holds for.
     *
     * @template T of Node
     *
     * @param  class-string<T>  $class
     * @param  callable(T): bool  $test
     * @return list<T>
     */
    public function findInstances(string $class, callable $test): array
    {
        return self::findInstancesIn($this->statements, $class, $test);
    }

    /**
     * Every node under the given nodes the test holds for, for a step that searches one part of a file.
     *
     * @param  Node|array<Node>  $nodes
     * @param  callable(Node): bool  $test
     * @return list<Node>
     */
    public static function findIn(Node|array $nodes, callable $test): array
    {
        $found = new NodeFinder()->find($nodes, $test);

        return array_values($found);
    }

    /**
     * Every node of the class under the given nodes that the test holds for, for a step that searches one part of a
     * file.
     *
     * @template T of Node
     *
     * @param  Node|array<Node>  $nodes
     * @param  class-string<T>  $class
     * @param  callable(T): bool  $test
     * @return list<T>
     */
    public static function findInstancesIn(Node|array $nodes, string $class, callable $test): array
    {
        $instances = new NodeFinder()->findInstanceOf($nodes, $class);

        return array_values(array_filter($instances, $test));
    }

    /**
     * Adds an import of the class after the file's last import, unless the file already imports a class under its
     * short name.
     */
    public function import(string $class): void
    {
        $short = strtolower(ClassNameText::shortName($class));
        $namespace = $this->namespaceNode();

        if (isset($this->imports()[$short])) {
            return;
        }

        $statements = $namespace === null ? $this->statements : array_values($namespace->stmts);
        $position = 0;

        foreach ($statements as $index => $statement) {
            if ($statement instanceof Use_) {
                $position = $index + 1;
            }
        }

        $name = new Name($class);
        $item = new UseItem($name);
        $import = new Use_([$item]);

        $name->setAttribute('parent', $item);
        $item->setAttribute('parent', $import);

        array_splice($statements, $position, 0, [$import]);

        if ($namespace === null) {
            $this->statements = $statements;
        } else {
            $namespace->stmts = $statements;
        }

        $this->markChanged();
    }

    /**
     * Imports each of the classes once.
     *
     * @param  list<string>  $classes
     */
    public function importAll(array $classes): void
    {
        foreach (array_unique($classes) as $class) {
            $this->import($class);
        }
    }

    /**
     * Puts the new node where the old one stands in its parent, and notes the change.
     */
    public function replace(Node $old, Node $new): void
    {
        $parent = $old->getAttribute('parent');

        $new->setAttribute('parent', $parent);

        $this->markChanged();

        foreach ($parent->getSubNodeNames() as $property) {
            if ($old === $parent->$property) {
                $parent->$property = $new;

                return;
            }

            $position = is_array($parent->$property) ? array_search($old, $parent->$property, true) : false;

            if ($position !== false) {
                $parent->$property[$position] = $new;

                return;
            }
        }
    }

    /**
     * The file's imports, by the short name or alias each gives, lowercase, to the class it names.
     *
     * @return array<string, string>
     */
    public function imports(): array
    {
        $imported = [];

        foreach ($this->nodesOf(UseItem::class) as $item) {
            $imported[strtolower($item->getAlias()->toString())] = $item->name->toString();
        }

        return $imported;
    }

    /**
     * The file's namespace statement, none for a file without one.
     */
    public function namespaceNode(): Namespace_|null
    {
        return $this->nodesOf(Namespace_::class)[0] ?? null;
    }

    /**
     * The name of the file's namespace; none for a file without one.
     *
     * @return Option<string>
     */
    public function namespaceName(): Option
    {
        foreach (Option::fromValue($this->namespaceNode()?->name) as $name) {
            return new Some($name->toString());
        }

        return new None();
    }

    /**
     * The full name a class name written in the file stands for, such as one in a doc comment: written in full with
     * its leading backslash, imported, or else in the file's namespace.
     */
    public function fullNameOf(string $name): string
    {
        if ($name[0] === '\\') {
            return substr($name, 1);
        }

        $imported = $this->imports()[strtolower($name)] ?? null;
        $inNamespace = $this->namespaceName()->map(static fn (string $namespace): string => "{$namespace}\\{$name}");

        return $imported ?? $inNamespace->getOrElse($name);
    }

    /**
     * Whether the file holds a test, or what tests share; a fixture is judged as the code it stands for.
     */
    public function isTest(): bool
    {
        $segments = explode('\\', $this->namespaceName()->getOrElse('Global'));

        return in_array('Tests', $segments, true) && ! in_array('Fixtures', $segments, true);
    }

    /**
     * Whether the class stands in the file's namespace, or both stand in none.
     */
    public function sharesNamespaceWith(string $class): bool
    {
        $namespace = ClassNameText::namespaceOf($class);

        return $this->namespaceName()->isSameAs(Option::fromValue($namespace));
    }

    /**
     * Removes the file: nothing of it is printed, and the run deletes it.
     */
    public function delete(): void
    {
        $this->isDeleted = true;
        $this->isChanged = false;

        $this->announceTouched();
    }

    /**
     * @return bool
     */
    public function isDeleted(): bool
    {
        return $this->isDeleted;
    }

    /**
     * Replaces the file's code with text a step worked out from committedCode(), such as lines broken at their
     * width. The tree no longer matches the code, so a text step runs after every tree step of the file.
     */
    public function rewriteText(string $contents): void
    {
        if ($this->writtenCode()->isSameAs(new Some($contents))) {
            return;
        }

        $this->committedCode = new Some($contents);
        $this->isTextRewritten = true;
        $this->isChanged = true;

        $this->announceTouched();
    }

    /**
     * Whether a step replaced the file's code with text, so its tree no longer matches it.
     */
    public function isTextRewritten(): bool
    {
        return $this->isTextRewritten;
    }

    /**
     * Notes that a step changed the file's tree, so the next commit prints it.
     */
    public function markChanged(): void
    {
        if ($this->isTextRewritten) {
            throw TreeChangedAfterRewrite::file($this->path);
        }

        $this->isChanged = true;

        $this->announceTouched();
    }

    /**
     * Asks the tree to keep this file, which a step may change after the walk that handed it out has ended.
     */
    public function whenTouched(Closure $keep): void
    {
        $this->onTouched = $keep;
    }

    /**
     * @return void
     */
    private function announceTouched(): void
    {
        $this->onTouched?->__invoke();
    }

    /**
     * Forgets what the step changed, a rewritten text too: the file keeps the code it had before the step.
     */
    public function dropChange(): void
    {
        $this->committedCode = $this->codeOfLastCommit;
        $this->isTextRewritten = $this->isTextRewritten && $this->codeOfLastCommit->isDefined();
        $this->isChanged = false;
    }

    /**
     * @return bool
     */
    public function isChanged(): bool
    {
        return $this->isChanged;
    }

    /**
     * Whether the file changed since it was read: it waits to be written.
     */
    public function isTouched(): bool
    {
        return $this->isDeleted || $this->isChanged || $this->committedCode->isDefined();
    }

    /**
     * Moves the file, as a class move does: it is written at the new path and the old one is removed.
     */
    public function moveTo(string $path): void
    {
        $this->path = $path;

        $this->markChanged();
    }

    /**
     * @return bool
     */
    public function isMoved(): bool
    {
        return $this->path !== $this->readPath;
    }

    /**
     * The file's code as the tree now holds it: untouched parts exactly as written, changed ones printed anew.
     */
    public function printed(Standard $printer): string
    {
        if ($this->isTextRewritten) {
            return $this->committedCode();
        }

        if ($this->original === []) {
            return $printer->prettyPrintFile($this->statements)."\n";
        }

        $tokens = new Emulative(PhpVersion::getNewestSupported())->tokenize($this->code);

        return $printer->printFormatPreserving($this->statements, $this->original, $tokens);
    }

    /**
     * Records the code a commit printed; the tree itself stays as it is.
     */
    public function commit(string $code): void
    {
        $this->committedCode = new Some($code);
        $this->codeOfLastCommit = $this->committedCode;
        $this->isChanged = false;
    }

    /**
     * The code to write: what the last commit printed, else the code as read; refused for a file that is not there
     * and was never written.
     */
    public function committedCode(): string
    {
        return $this->writtenCode()->getOrCall($this->refuseMissingCode(...));
    }

    /**
     * The code to write, what the last commit printed, else the code as read; none for a file that is not there and
     * was never written.
     *
     * @return Option<string>
     */
    public function writtenCode(): Option
    {
        return $this->committedCode->orElse($this->readCode);
    }

    /**
     * The code as it was read; none for a file that was not there.
     *
     * @return Option<string>
     */
    public function codeAsRead(): Option
    {
        return $this->readCode;
    }

    /**
     * Whether a step of the run gave the file other code than it was read with: new code, code for a file that was not
     * there, or its removal.
     */
    public function hasNewCode(): bool
    {
        return $this->isDeleted || ! $this->writtenCode()->isSameAs($this->readCode);
    }

    /**
     * Refuses to give the code of a file that is not there.
     *
     * @throws FileNotThere
     */
    private function refuseMissingCode(): never
    {
        throw FileNotThere::file($this->path);
    }
}
