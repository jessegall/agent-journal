<?php

declare(strict_types=1);

namespace Tools\Refactoring;

use FilesystemIterator;
use LogicException;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\Exceptions\ParsedTwice;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The base of a refactoring tool: it reads each PHP file under the paths named once, through the tree ParsedTreeCache
 * keeps for the tests too, asks the tool for its edits, and prints the files it changes or writes them with --apply.
 *
 *   php tools/refactoring/<tool>.php [--apply] <file or folder>...
 */
abstract class RefactoringTool
{
    /**
     * @var array<string, true>
     */
    private array $readPaths = [];

    /**
     * @var list<string>
     */
    private array $handWork = [];

    private bool $isApplying = false;

    /**
     * The files the tool makes, by path.
     *
     * @var array<string, string>
     */
    private array $newFiles = [];

    /**
     * The changes this tool makes to one file; what it cannot change it leaves for a hand fix with leaveForHand().
     *
     * @return list<SourceEdit>
     */
    abstract protected function editsOf(ParsedFile $file): array;

    /**
     * The hand-written PHP files under the given files and folders.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public static function phpFilesUnder(array $paths): array
    {
        $files = [];

        foreach ($paths as $path) {
            if (is_file($path)) {
                $files[] = $path;

                continue;
            }

            $folder = new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS);

            foreach (new RecursiveIteratorIterator($folder) as $entry) {
                if ($entry->isFile() && DomainFileReader::isHandWrittenPhp($entry->getPathname())) {
                    $files[] = $entry->getPathname();
                }
            }
        }

        return $files;
    }

    /**
     * Runs the tool on the arguments of the command line, and answers 1 when work is left for a hand fix.
     *
     * @param  list<string>  $arguments
     */
    final public function run(array $arguments): int
    {
        $this->isApplying = in_array('--apply', $arguments, true);
        $paths = array_values(array_filter(array_slice($arguments, 1), self::isPath(...)));

        foreach (self::phpFilesUnder($paths) as $path) {
            $this->fix($this->parsedOnce($path));
        }

        foreach ($this->newFiles as $path => $code) {
            $this->writeNew($path, $code);
        }

        foreach ($this->handWork as $line) {
            echo "by hand: {$line}\n";
        }

        if ($this->handWork === []) {
            return 0;
        }

        return 1;
    }

    /**
     * A file the tool makes, such as a new command, written once the run applies its edits and only named otherwise.
     */
    protected function addNewFile(string $path, string $code): void
    {
        $this->newFiles[$path] = $code;
    }

    private function writeNew(string $path, string $code): void
    {
        echo "new {$path}\n";

        if (! $this->isApplying) {
            return;
        }

        $folder = dirname($path);

        if (! is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        file_put_contents($path, $code);
    }

    protected function leaveForHand(ParsedFile $file, string $what): void
    {
        $this->handWork[] = "{$file->path}: {$what}";
    }

    /**
     * The edit that imports the class, in name order among the file's imports; none when the file imports it.
     *
     * @param  class-string|string  $class
     * @return list<SourceEdit>
     */
    protected function importEdits(ParsedFile $file, string $class): array
    {
        $imports = new NodeFinder()->findInstanceOf($file->statements, Use_::class);
        $importedNames = array_map(self::importedName(...), $imports);

        if (in_array($class, $importedNames, true)) {
            return [];
        }

        foreach ($imports as $import) {
            if (strcmp(self::importedName($import), $class) > 0) {
                return [SourceEdit::inserting($import->getStartFilePos(), "use {$class};\n")];
            }
        }

        $last = $imports === [] ? null : $imports[count($imports) - 1];

        if ($last !== null) {
            return [SourceEdit::inserting($last->getEndFilePos() + 1, "\nuse {$class};")];
        }

        $namespace = new NodeFinder()->findFirstInstanceOf($file->statements, Namespace_::class);
        $semicolon = $namespace?->name?->getEndFilePos() ?? throw new LogicException("{$file->path} has no namespace.");

        return [SourceEdit::inserting($semicolon + 2, "\n\nuse {$class};")];
    }

    /**
     * The edit that drops the import of the class when every name of it in the file lies inside the removed nodes.
     *
     * @param  list<Node>  $removed
     * @return list<SourceEdit>
     */
    protected function unusedImportEdits(ParsedFile $file, string $class, array $removed): array
    {
        $names = new NodeFinder()->find($file->statements, static fn (Node $node) => $node instanceof Name
            && ! $node->getAttribute('parent') instanceof UseItem
            && $node->toString() === $class);

        foreach ($names as $name) {
            if (! self::liesInside($name, $removed)) {
                return [];
            }
        }

        foreach (new NodeFinder()->findInstanceOf($file->statements, Use_::class) as $import) {
            if (self::importedName($import) === $class) {
                return [SourceEdit::removingLinesOf($file->code, $import)];
            }
        }

        return [];
    }

    private static function isPath(string $argument): bool
    {
        return ! str_starts_with($argument, '--');
    }

    private static function importedName(Use_ $import): string
    {
        return $import->uses[0]->name->toString();
    }

    /**
     * @param  list<Node>  $nodes
     */
    private static function liesInside(Node $inner, array $nodes): bool
    {
        foreach ($nodes as $node) {
            $isInside = $inner->getStartFilePos() >= $node->getStartFilePos()
                && $inner->getEndFilePos() <= $node->getEndFilePos();

            if ($isInside) {
                return true;
            }
        }

        return false;
    }

    /**
     * The file's one tree of this run; a second read of the same file stops the run.
     */
    private function parsedOnce(string $path): ParsedFile
    {
        if (isset($this->readPaths[$path])) {
            throw ParsedTwice::for($path);
        }

        $this->readPaths[$path] = true;

        return ParsedFile::fromPath($path);
    }

    private function fix(ParsedFile $file): void
    {
        $edits = $this->editsOf($file);

        if ($edits === []) {
            return;
        }

        echo "changed {$file->path}\n";

        if ($this->isApplying) {
            file_put_contents($file->path, self::edited($file, $edits));
        }
    }

    /**
     * The file's code with the edits made, the last first so earlier offsets stay right.
     *
     * @param  list<SourceEdit>  $edits
     */
    private static function edited(ParsedFile $file, array $edits): string
    {
        usort($edits, static fn (SourceEdit $first, SourceEdit $second) => $second->start <=> $first->start);
        $code = $file->code;

        foreach ($edits as $index => $edit) {
            $next = $edits[$index + 1] ?? null;

            if ($next !== null && $edit->overlaps($next)) {
                throw new LogicException("{$file->path} has two edits over the same code at {$edit->start}.");
            }

            $code = substr_replace($code, $edit->text, $edit->start, $edit->end - $edit->start);
        }

        return $code;
    }
}
