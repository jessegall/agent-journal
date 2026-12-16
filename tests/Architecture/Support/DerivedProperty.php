<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Str;

/**
 * A value a component works out and gives to a child, which is given all the value is made of too.
 */
final readonly class DerivedProperty
{
    /**
     * The text.
     */
    private const string TEXT = '~"[^"\n]*"|`[^`]*`~';

    /**
     * @param  string  $child  the tag of the child
     * @param  string  $property  the prop the child gets it in
     * @param  ScriptStatement  $statement  the computed value
     * @param  list<string>  $sources  the names it is made of
     * @param  int  $line
     */
    private function __construct(
        public string $child,
        public string $property,
        public ScriptStatement $statement,
        public array $sources,
        public int $line,
    ) {}

    /**
     * Those in a Vue file, in the order of its template.
     *
     * @param  string  $code
     * @return list<self>
     */
    public static function in(string $code): array
    {
        $script = ComponentScript::of($code);
        $computed = [];

        foreach ($script->statements ?? [] as $statement) {
            if ($statement->section->is(ScriptSection::Computed)) {
                $computed[$statement->declared()[0] ?? ''] = $statement;
            }
        }

        $found = [];

        foreach (VueTemplateReader::templateOf($code)?->withDescendants() ?? [] as $element) {
            $given = $element->isComponent() ? self::valuesGivenTo($element) : [];

            foreach ($given as $property => $name) {
                $sources = isset($computed[$name]) ? self::sourcesOf($computed[$name]) : [];

                if ($sources !== [] && array_diff($sources, $given) === []) {
                    $found[] = new self($element->tag, $property, $computed[$name], $sources, $element->line);
                }
            }
        }

        return $found;
    }

    /**
     * The props a child gets a whole value of the script in, by that value's name.
     *
     * @param  VueElement  $element
     * @return array<string, string>
     */
    private static function valuesGivenTo(VueElement $element): array
    {
        $given = [];

        foreach ($element->attributes as $attribute) {
            $isWhole = preg_match('/^\w+$/', (string) $attribute->value) === 1;

            if ($attribute->isBound() && ! $attribute->isListener() && ! $attribute->isDirective() && $isWhole) {
                $given[Str::camel($attribute->plainName())] = (string) $attribute->value;
            }
        }

        return $given;
    }

    /**
     * The props and the values of the script the computed value reads.
     *
     * @param  ScriptStatement  $statement
     * @return list<string>
     */
    private static function sourcesOf(ScriptStatement $statement): array
    {
        $code = (string) preg_replace(self::TEXT, '""', $statement->code);

        preg_match_all('/\bprops\.(\w+)|(?<![\w.$])([a-z]\w*)\.value\b/', $code, $names);

        return array_values(array_unique(array_filter([...$names[1], ...$names[2]])));
    }
}
