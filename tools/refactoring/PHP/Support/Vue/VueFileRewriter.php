<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Parsing\MatchRemover;
use Tools\Refactoring\PHP\Support\SourceEdit;

/**
 * Writes a Vue file anew with components in place of its own markup, and its imports as it then needs them.
 */
final readonly class VueFileRewriter
{
    /**
     * The comment.
     */
    private const string COMMENT = '~/\*.*?\*/|(?<![:"\'])//[^\n]*|<!--.*?-->~s';

    /**
     * The file's code with each piece of markup replaced by a component's tag, the components imported, and the imports only the
     * replaced markup used gone.
     *
     * @param  VueFile  $file
     * @param  list<SourceEdit>  $edits
     * @param  list<string>  $components  the paths of the components it now uses
     * @param  list<string>  $candidates  the names the replaced markup used
     * @return string
     */
    public static function rewritten(VueFile $file, array $edits, array $components, array $candidates): string
    {
        usort($edits, static fn (SourceEdit $one, SourceEdit $other): int => $other->start <=> $one->start);

        $code = $file->code;

        foreach ($edits as $edit) {
            $code = substr_replace($code, $edit->text, $edit->start, $edit->end - $edit->start);
        }

        foreach ($candidates as $name) {
            $code = self::withoutUnusedImport(new VueFile($file->path, $code), $name);
        }

        foreach ($components as $component) {
            $code = self::withImport(new VueFile($file->path, $code), $component);
        }

        return $code;
    }

    /**
     * The code without the import of the component, when nothing else uses it.
     */
    private static function withoutUnusedImport(VueFile $file, string $name): string
    {
        $import = $file->importOf($name);

        if ($import === null) {
            return $file->code;
        }

        $statement = substr($file->code, $import->start, $import->end - $import->start);
        $rest = substr_replace($file->code, '', $import->start, $import->end - $import->start);
        $isUsed = preg_match("/\\b{$name}\\b/", MatchRemover::remove(self::COMMENT, $rest)) === 1;

        if ($isUsed) {
            return $file->code;
        }

        $others = array_values(array_diff($import->named, [$name]));

        if ($import->default === $name || $others === []) {
            return $rest;
        }

        $kept = (string) preg_replace('/\{.*\}/s', '{ '.implode(', ', $others).' }', $statement);

        return substr_replace($file->code, $kept, $import->start, $import->end - $import->start);
    }

    /**
     * The code with an import of the component after the last one of a component.
     */
    private static function withImport(VueFile $file, string $component): string
    {
        $name = basename($component, '.vue');
        $statement = "import {$name} from \"".VueFile::specifierOf($component, $file->path)."\";\n";
        $values = array_filter($file->imports(), static fn (VueImport $import): bool => ! $import->isType);
        $components = array_filter($values, static fn (VueImport $import): bool => str_ends_with($import->specifier, '.vue'));
        $last = array_last($components) ?? array_last($values);

        if ($last !== null) {
            return substr_replace($file->code, $statement, $last->end, 0);
        }

        if (preg_match('/<script setup[^>]*>\n/', $file->code, $script, PREG_OFFSET_CAPTURE) === 1) {
            $start = $script[0][1] + strlen($script[0][0]);
            $rest = substr($file->code, $start);
            $needsBlankLine = ! str_starts_with($rest, "\n") && ! str_starts_with($rest, '</script>');
            $written = $needsBlankLine ? "{$statement}\n" : $statement;

            return substr_replace($file->code, $written, $start, 0);
        }

        return "<script setup lang=\"ts\">\n{$statement}</script>\n\n{$file->code}";
    }
}
