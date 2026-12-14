<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Str;

/**
 * The names of a component's constants, which are written in capitals.
 */
final readonly class ConstantName
{
    /**
     * The name each constant has to get that is not in capitals, by the name it has.
     *
     * @param  string  $code
     * @return array<string, string>
     */
    public static function renamesIn(string $code): array
    {
        $renames = [];

        foreach (ComponentScript::of($code)->statements ?? [] as $statement) {
            foreach ($statement->section->is(ScriptSection::Constants) ? $statement->declared() : [] as $name) {
                if (preg_match('/[a-z]/', $name) === 1) {
                    $renames[$name] = Str::upper(Str::snake($name));
                }
            }
        }

        return $renames;
    }
}
