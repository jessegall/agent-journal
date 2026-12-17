<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Instructions\Exceptions\InstructionRefused;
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
        $pattern = '/(?<=^|\s)'.preg_quote($walk->prefix, '/').'([^\s`]+)/';

        foreach ($segments as $index => $segment) {
            if ($index % 2 === 0) {
                $segments[$index] = (string) preg_replace_callback($pattern, fn (array $match): string => $this->importOf($walk, $match[1], $depth), $segment);
            }
        }

        return implode('`', $segments);
    }

    /**
     * The text an import stands for: the named file expanded in turn, nothing for one of the program's own files, and the
     * import as it is once the depth is used up; refused for a file no import may read.
     */
    private function importOf(ImportWalk $walk, string $target, int $depth): string
    {
        $path = ImportPath::resolve($walk->currentFolder(), $target);

        $chain = [
            ...$walk->chain,
            $target,
        ];

        $path->assertReadable($chain, $walk->chain, $walk->format->privateFiles);

        if (in_array($path->value, $walk->format->files, true)) {
            return '';
        }

        if ($depth === 0) {
            return $walk->prefix.$target;
        }

        $text = $this->readImport($walk, $path->value, $chain);

        return $this->expandText($walk->into($path->value), $text, $depth - 1);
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
            throw InstructionRefused::importRefused($chain, $refusal->getMessage(), $refusal);
        }

        return $read->getOrThrow(InstructionRefused::importRefused($chain, __('core.instructions.import_reason.missing')));
    }
}
