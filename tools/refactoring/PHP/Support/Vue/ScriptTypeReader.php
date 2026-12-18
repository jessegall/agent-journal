<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;

/**
 * Finds what a TypeScript type holds by reading the files that declare the types it names.
 */
final class ScriptTypeReader
{
    /**
     * @var array<string, Option<VueFile>>
     */
    private array $files = [];

    /**
     * @param  Closure(string): Option<string>  $codeOf  the code of a file of the project, by its path from the project's
     *                                                   folder; none for a file that is not there
     */
    public function __construct(private readonly Closure $codeOf) {}

    /**
     * The type of a field of the type; none when it cannot be read.
     */
    public function fieldOf(ScriptType $type, string $name): ScriptType|null
    {
        return $this->fieldsOf($type)[$name] ?? null;
    }

    /**
     * The fields of an object type; one that may be left out may also be undefined. Empty when the type cannot be read.
     *
     * @param  ScriptType  $type
     * @return array<string, ScriptType>
     */
    public function fieldsOf(ScriptType $type): array
    {
        $declared = $this->declared($type->present());

        if ($declared === null || ! str_starts_with($declared->written, '{')) {
            return [];
        }

        $fields = [];

        foreach (ScriptText::split((string) ScriptText::within($declared->written, 0), ";,\n") as $field) {
            if (preg_match('/^(?:readonly\s+)?["\']?([\w$-]+)["\']?(\?)?\s*:\s*(.+)$/s', $field, $match) === 1) {
                $written = $match[2] === '?' ? "{$match[3]} | undefined" : $match[3];

                $fields[$match[1]] = new ScriptType($written, $declared->path);
            }
        }

        return $fields;
    }

    /**
     * The type of one item of a list type; none when it is no list.
     */
    public function itemOf(ScriptType $type): ScriptType|null
    {
        $written = $type->present()->written;

        if (preg_match('/^(?:readonly\s+)?(.+)\[\]$/s', $written, $list) === 1) {
            return new ScriptType(trim($list[1], '() '), $type->path);
        }

        if (preg_match('/^(?:Readonly)?Array<(.+)>$/s', $written, $list) === 1) {
            return new ScriptType($list[1], $type->path);
        }

        return null;
    }

    /**
     * The file a type of this name is declared in, as another file imports it; none when the file knows no such type.
     */
    public function pathOf(string $name, string $path): string|null
    {
        foreach ($this->file($path) as $file) {
            foreach ($file->imports() as $import) {
                if (in_array($name, $import->named, true)) {
                    return $file->targetOf($import->specifier) ?? $import->specifier;
                }
            }

            if ($this->bodyOf($name, $file) !== null) {
                return $path;
            }
        }

        return null;
    }

    /**
     * The type with its name replaced by what it stands for; none when that cannot be found.
     */
    private function declared(ScriptType $type): ScriptType|null
    {
        if (preg_match('/^\w+$/', $type->written) !== 1) {
            return $type;
        }

        $path = $this->pathOf($type->written, $type->path);
        $written = $path === null ? null : $this->bodyIn($type->written, $path);

        if ($written === null) {
            return null;
        }

        return new ScriptType($written, (string) $path);
    }

    /**
     * The body of the type of the name the module declares; none when it is not there or declares no such type.
     */
    private function bodyIn(string $name, string $path): string|null
    {
        foreach ($this->file($path) as $file) {
            return $this->bodyOf($name, $file);
        }

        return null;
    }

    /**
     * @param  string  $name
     * @param  VueFile  $file
     * @return string|null
     */
    private function bodyOf(string $name, VueFile $file): string|null
    {
        $isFound = preg_match("/\\b(?:type {$name} = |interface {$name} )/", $file->code, $match, PREG_OFFSET_CAPTURE) === 1;

        if (! $isFound) {
            return null;
        }

        $body = substr($file->code, $match[0][1] + strlen($match[0][0]));

        if (str_starts_with($body, '{')) {
            return '{'.ScriptText::within($body, 0).'}';
        }

        return ScriptText::split($body, ';')[0];
    }

    /**
     * The module's file; none when no file holds the module.
     *
     * @param  string  $path
     * @return Option<VueFile>
     */
    private function file(string $path): Option
    {
        return $this->files[$path] ??= $this->codeAt($path)->map(self::fileOf($path, ?));
    }

    /**
     * The module's code as a file.
     */
    private static function fileOf(string $path, string $code): VueFile
    {
        return new VueFile($path, $code);
    }

    /**
     * The code of a module, which an import names without its extension: of the first of its possible files that holds
     * code; none when no file holds the module.
     *
     * @param  string  $path
     * @return Option<string>
     */
    private function codeAt(string $path): Option
    {
        foreach ([
            $path,
            "{$path}.ts",
            "{$path}/index.ts",
        ] as $candidate) {
            foreach (($this->codeOf)($candidate)->flatMap(Option::fromValue(...)) as $code) {
                return new Some($code);
            }
        }

        return new None();
    }
}
