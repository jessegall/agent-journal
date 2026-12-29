<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Error;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use RuntimeException;
use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\StrictUnifiedDiffOutputBuilder;
use Tests\Architecture\Support\ShippedMigrationList;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\Exceptions\RefactorStepBroke;

/**
 * Commits what the steps changed: after each step it prints every changed file with the format-preserving printer
 * against the file's one parse and refuses code that no longer parses; once every tool has run it writes the files,
 * or, on a dry run, shows each change as a diff. It never parses the tree again.
 */
final readonly class Committer
{
    private CodePrinter $printer;

    private Parser $parser;

    public function __construct(private bool $isApplying)
    {
        $this->printer = new CodePrinter();
        $this->parser = new ParserFactory()->createForNewestSupportedVersion();
    }

    /**
     * Prints each file the step changed and records its code. A file that would no longer parse stops the run, or, for a
     * tool that skips failures, is reported and keeps its code from before the step. A shipped migration keeps its code.
     */
    public function commit(CodebaseTree $tree, string $step, bool $skipsFailures = false): void
    {
        self::dropShippedMigrations($tree);

        $changed = $tree->changedFiles();

        if ($changed !== []) {
            NodeIndex::forgetLayouts();
        }

        foreach ($changed as $file) {
            $code = $file->printed($this->printer);

            try {
                $this->assertParses($file, $code, $step);

                $file->commit($code);
            } catch (RefactorStepBroke $broken) {
                if (! $skipsFailures) {
                    throw $broken;
                }

                fwrite(STDERR, $broken->getMessage()." The file keeps its code from before the step.\n");

                $file->dropChange();
            }
        }
    }

    /**
     * Writes every file the tools changed, removing the old place of a moved one, or shows the diffs on a dry run;
     * answers the paths it wrote or would write.
     *
     * @param  CodebaseTree  $tree
     * @return list<string>
     */
    public function writeAll(CodebaseTree $tree): array
    {
        $paths = [];
        $files = $tree->touchedFiles();

        foreach ($files as $file) {
            if ($file->isTouched() && (! $tree->permitsWrite($file->path) || ! $tree->permitsWrite($file->readPath))) {
                throw new RuntimeException("The refactor would write outside the selected package: {$file->path}.");
            }
        }

        foreach ($files as $file) {
            if ($file->isTouched()) {
                $this->isApplying ? self::write($file) : self::showDiff($file);

                $paths[] = $file->path;
            }
        }

        return $paths;
    }

    /**
     * Drops the change of every migration that was shipped, as installations ran it with the code it has.
     */
    private static function dropShippedMigrations(CodebaseTree $tree): void
    {
        $shipped = $tree->shippedMigrations();

        foreach ($tree->changedFiles() as $file) {
            if (ShippedMigrationList::isMigration($file->readPath) && $shipped->names($file->readPath)) {
                $file->dropChange();
            }
        }
    }

    /**
     * @param  TreeFile  $file
     * @param  string  $code
     * @param  string  $step
     *
     * @throws RefactorStepBroke
     */
    private function assertParses(TreeFile $file, string $code, string $step): void
    {
        if (pathinfo($file->path, PATHINFO_EXTENSION) !== 'php') {
            return;
        }

        try {
            $this->parser->parse($code);
        } catch (Error $error) {
            throw RefactorStepBroke::file($step, $file->path, $error);
        }
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private static function write(TreeFile $file): void
    {
        if ($file->isDeleted()) {
            self::delete($file->readPath);

            return;
        }

        $folder = dirname($file->path);

        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        file_put_contents($file->path, $file->committedCode());

        if ($file->isMoved()) {
            self::delete($file->readPath);
        }
    }

    /**
     * Deletes the file, and each folder that holds nothing after it.
     */
    private static function delete(string $path): void
    {
        unlink($path);

        $folder = dirname($path);

        while (is_dir($folder) && array_diff(scandir($folder) ?: [], ['.', '..', '.DS_Store']) === []) {
            array_map(unlink(...), glob("{$folder}/.DS_Store") ?: []);

            rmdir($folder);

            $folder = dirname($folder);
        }
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private static function showDiff(TreeFile $file): void
    {
        $options = [
            'fromFile' => $file->readPath,
            'toFile' => $file->path,
        ];

        $differ = new Differ(new StrictUnifiedDiffOutputBuilder($options));

        $before = $file->codeAsRead()->getOrElse([]);

        if ($file->isDeleted()) {
            echo $differ->diff($before, []);

            return;
        }

        echo $differ->diff($before, $file->committedCode());
    }
}
