<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use App\Engine\Options\Option;
use InvalidArgumentException;
use Override;
use PhpParser\Node;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Points the paths a file names in its strings at a folder's new place: every string, or part of an interpolated one,
 * that holds the old path
 * gets the new one, the rest of the file unchanged. For a folder moved with its classes:
 *
 *   php tools/refactor replace-path app/Support/Files/ app/Files/ [--apply]
 *
 * In an extension its other files, such as composer.json, README.md and the frontend, get the new path too.
 */
final class ReplacePath extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    public function __construct(private readonly string $old, private readonly string $new) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $named = array_values(array_filter($arguments, static fn (string $argument) => Option::fromValue(trim($argument))->isDefined() && ! str_starts_with($argument, '--')));

        $refusal = new InvalidArgumentException('Name the old path and the new one.');
        $old = Option::fromArraysValue($named, 0)->getOrThrow($refusal);
        $new = Option::fromArraysValue($named, 1)->getOrThrow($refusal);

        return new self($old, $new);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->replacePaths(...), $this->replaceInTexts(...)];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function replacePaths(CodebaseTree $tree): void
    {
        if (Option::fromValue($this->old)->isEmpty()) {
            return;
        }

        foreach ($tree->files($this->old) as $file) {
            if ($file->hasNewCode()) {
                continue;
            }

            $code = $file->committedCode();
            $spans = $this->spansIn($file->statements);

            if ($spans === []) {
                continue;
            }

            krsort($spans);

            foreach ($spans as $start => $end) {
                $text = substr($code, $start, $end - $start + 1);
                $code = substr($code, 0, $start).str_replace($this->old, $this->new, $text).substr($code, $end + 1);
            }

            $file->rewriteText($code);
        }
    }

    private function replaceInTexts(CodebaseTree $tree): void
    {
        if (! $tree->isPackage() || Option::fromValue($this->old)->isEmpty()) {
            return;
        }

        foreach ($tree->packageTextFiles() as $file) {
            $file->rewriteText(str_replace($this->old, $this->new, $file->committedCode()));
        }
    }

    /**
     * The start and end of every string literal that holds the old path, by its start.
     *
     * @param  list<Node>  $statements
     * @return array<int, int>
     */
    private function spansIn(array $statements): array
    {
        $spans = [];

        $finder = new NodeFinder();

        $strings = [
            ...$finder->findInstanceOf($statements, String_::class),
            ...$finder->findInstanceOf($statements, InterpolatedStringPart::class),
        ];

        foreach ($strings as $string) {
            if (str_contains($string->value, $this->old)) {
                $spans[$string->getStartFilePos()] = $string->getEndFilePos();
            }
        }

        return $spans;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a file naming a moved folder in a string and in a comment: only the string changes.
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
                    ToolFixtureCase::onPackage(
                        'the path follows in the strings of an extension, and in its texts and frontend',
                        ReplacePath::fromArguments(['components/books/', 'components/library/']),
                        'tests/Fixtures/RefactorTools/PackagePaths',
                    ),
                    new ToolFixtureCase(
                        'the path in a string follows the folder, and a comment stays',
                        ReplacePath::fromArguments(['old/Shelves/', 'new/Shelves/']),
                        ['tests/Fixtures/RefactorTools/ReplacePath/Shelf.php'],
                    ),
                ];
            }
        };
    }
}
