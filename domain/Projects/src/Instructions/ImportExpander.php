<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Instructions\Exceptions\InstructionRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;

/**
 * Replaces each import of a project's instruction file with the text of the file it names, relative to the file that
 * holds it, down to the depth the program reads; text in a code block or span that only looks like an import stays.
 */
final readonly class ImportExpander
{
    /**
     * The code block mark.
     */
    private const string CODE_BLOCK_MARK = '```';

    public function __construct(private CheckoutFileReader $files) {}

    /**
     * The file's text with its imports expanded; the text as it is for a program that has no imports.
     */
    public function expand(Actor $actor, InstructionFileFormat $format, string $path, string $text): string
    {
        foreach ($format->importPrefix as $prefix) {
            return $this->expandText(new ImportWalk($actor, $format, $prefix, [$path]), $text, $format->importDepth);
        }

        return $text;
    }

    /**
     * The text with the imports outside code blocks expanded.
     */
    private function expandText(ImportWalk $walk, string $text, int $depth): string
    {
        $lines = explode("\n", $text);
        $isInCodeBlock = false;
        $expanded = [];

        foreach ($lines as $line) {
            $isCodeBlockMark = str_starts_with(ltrim($line), self::CODE_BLOCK_MARK);

            $isInCodeBlock = $isCodeBlockMark !== $isInCodeBlock;

            $expanded[] = $this->lineOf($walk, $line, $depth, $isCodeBlockMark || $isInCodeBlock);
        }

        return implode("\n", $expanded);
    }

    /**
     * The line as it is in a code block, else with its imports expanded.
     */
    private function lineOf(ImportWalk $walk, string $line, int $depth, bool $isCode): string
    {
        if ($isCode) {
            return $line;
        }

        return $this->expandLine($walk, $line, $depth);
    }

    /**
     * The line with the imports outside code spans expanded.
     */
    private function expandLine(ImportWalk $walk, string $line, int $depth): string
    {
        $segments = explode('`', $line);

        foreach ($segments as $index => $segment) {
            if ($index % 2 === 0) {
                $segments[$index] = $this->expandSegment($walk, $segment, $depth);
            }
        }

        return implode('`', $segments);
    }

    /**
     * The part of a line outside code spans with each import replaced by the text it stands for, or left out when it
     * stands for none.
     */
    private function expandSegment(ImportWalk $walk, string $segment, int $depth): string
    {
        $pattern = '/(?<=^|\s)'.preg_quote($walk->prefix, '/').'([^\s`]+)/';
        $textsAndImports = preg_split($pattern, $segment, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$segment];
        $pieces = [];

        foreach ($textsAndImports as $index => $word) {
            if ($index % 2 === 0) {
                $pieces[] = $word;

                continue;
            }

            foreach ($this->importOf($walk, $word, $depth) as $text) {
                $pieces[] = $text;
            }
        }

        return implode($pieces);
    }

    /**
     * The text an import stands for: the named file expanded in turn, none for one of the program's own files, and the
     * import as it is once the depth is used up; refused for a file no import may read.
     *
     * @param  ImportWalk  $walk
     * @param  string  $target
     * @param  int  $depth
     * @return Option<string>
     */
    private function importOf(ImportWalk $walk, string $target, int $depth): Option
    {
        $path = ImportPath::resolve($target, $walk->currentFolder());

        $chain = [
            ...$walk->chain,
            $target,
        ];

        $path->assertReadable($chain, $walk->chain, $walk->format->privateFiles);

        if (in_array($path->value, $walk->format->files, true)) {
            return new None();
        }

        if ($depth === 0) {
            return new Some($walk->prefix.$target);
        }

        $text = $this->readImport($walk, $path->value, $chain);
        $expanded = $this->expandText($walk->into($path->value), $text, $depth - 1);

        return new Some($expanded);
    }

    /**
     * The imported file's text; refused with its chain when it is private, missing or out of reach.
     *
     * @param  ImportWalk  $walk
     * @param  string  $path
     * @param  list<string>  $chain
     * @return string
     */
    private function readImport(ImportWalk $walk, string $path, array $chain): string
    {
        try {
            $read = $this->files->readImported($walk->actor, $path, $walk->format->privateFiles);
        } catch (CheckoutFileRefused $refusal) {
            throw InstructionRefused::importRefused($chain, $refusal->getMessage(), new Some($refusal));
        }

        return $read->getOrThrow(
            InstructionRefused::importRefused($chain, __('core.instructions.import_reason.missing')),
        );
    }
}
