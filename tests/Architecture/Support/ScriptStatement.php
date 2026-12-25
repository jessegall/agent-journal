<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tools\Refactoring\PHP\Support\Vue\ScriptText;

/**
 * One statement of a component's script, with the comment above it.
 */
final readonly class ScriptStatement
{
    private const string TEXT = '~"[^"\n]*"|\'[^\'\n]*\'|//[^\n]*~';

    /**
     * A function written with an arrow, up to the comma or the bracket that ends it.
     */
    private const string WRITTEN_FUNCTION = '~(?(DEFINE)(?<round>\((?:[^()]++|(?&round))*\))(?<curly>\{(?:[^{}]++|(?&curly))*\}))'
        .'(?:\([^()]*\)|\b\w+)(?:: [^=()]+)? => (?:(?&curly)|(?:[^,(){}]++|(?&round)|(?&curly))*)~';

    /**
     * The bracket of a list of values that starts on the line of its first value.
     */
    private const string JOINED_LIST = '/(?:(?<=[<(])|(?<=, )|(?<=,\n    ))\{(?=[^\n}])(?![^{}]*\}\[)/';

    public ScriptSection $section;

    public function __construct(
        public string $comment,
        public string $code,
        public int $line,
    ) {
        $this->section = ScriptSection::of($code);
    }

    /**
     * Whether the statement makes a form.
     */
    public function isForm(): bool
    {
        return preg_match('/^const \w+(?:: .+?)? = useForm\b/s', $this->code) === 1;
    }

    /**
     * The code as it stands in its section: what a component declares to others and a form have each of their values on a line of
     * its own.
     */
    public function written(): string
    {
        if (! $this->section->isDeclaration() && ! $this->isForm()) {
            return $this->code;
        }

        $written = $this->code;

        while (preg_match(self::JOINED_LIST, $written, $list, PREG_OFFSET_CAPTURE) === 1) {
            $start = $list[0][1];
            $values = (string) ScriptText::within($written, $start);
            $isType = $written[$start - 1] === '<';
            $separator = $isType ? ';' : ',';
            $lines = array_filter(ScriptText::split($values, $isType ? ';,' : ','));
            $indent = str_repeat(' ', strspn($written, ' ', (int) strrpos(substr($written, 0, $start), "\n") + 1));
            $inner = implode('', array_map(static fn (string $value): string => "{$indent}    {$value}{$separator}\n", $lines));

            $written = substr_replace($written, "{\n{$inner}{$indent}}", $start, strlen($values) + 2);
        }

        return $written;
    }

    /**
     * The names the statement declares.
     *
     * @return list<string>
     */
    public function declared(): array
    {
        if (preg_match('/^(?:const|let) ([\[{])(.*?)[\]}] = /s', $this->code, $list) === 1) {
            preg_match_all('/(?:\w+\s*:\s*)?(\w+)(?:\s*=[^,]+)?\s*(?:,|$)/', $list[2], $names);

            return $names[1];
        }

        preg_match('/^(?:const|let|(?:async )?function) (\w+)/', $this->code, $name);

        return array_slice($name, 1);
    }

    /**
     * Whether the code uses the name as it runs, so not inside a function it only writes down.
     */
    public function uses(string $name): bool
    {
        return self::names((string) preg_replace([self::TEXT, self::WRITTEN_FUNCTION], ['""', ''], $this->code), $name);
    }

    /**
     * Whether the code names it anywhere, also inside a function it writes down.
     */
    public function mentions(string $name): bool
    {
        return self::names((string) preg_replace(self::TEXT, '""', $this->code), $name);
    }

    private static function names(string $code, string $name): bool
    {
        return preg_match('/(?<![\w$.])'.preg_quote($name, '/').'(?![\w$]|\s*\??:(?!:))/', $code) === 1;
    }
}
