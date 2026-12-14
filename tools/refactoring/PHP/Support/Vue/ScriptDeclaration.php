<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * A constant or a function of a Vue file's script, with the comment above it.
 */
final readonly class ScriptDeclaration
{
    /**
     * The names of the language's types and of the browser.
     */
    private const array KNOWN = [
        'string',
        'number',
        'boolean',
        'unknown',
        'function',
        'async',
        'await',
        'for',
        'while',
        'Set',
        'Map',
        'Promise',
        'window',
        'document',
        'Intl',
        'Record',
        'Readonly',
        'keyof',
        'is',
        'satisfies',
        'continue',
        'break',
    ];

    /**
     * @param  string  $name
     * @param  string  $code  the whole statement, without its comment
     * @param  string  $comment
     * @param  int  $start  where its comment starts, or else the statement
     * @param  int  $end  where the statement ends
     */
    public function __construct(
        public string $name,
        public string $code,
        public string $comment,
        public int $start,
        public int $end,
    ) {}

    /**
     * The names it takes from its script.
     *
     * @return list<string>
     */
    public function names(): array
    {
        preg_match_all('/\b(?:const|let)\s+(\w+)|\b(?:const|let)\s+[\[{]([^\]}]*)[\]}]/', $this->code, $locals);
        preg_match_all('/function \w+\(([^)]*)\)/', $this->code, $parameters);

        $names = [
            $this->name,
            ...self::KNOWN,
            ...$locals[1],
        ];

        foreach ([
            ...$locals[2],
            ...$parameters[1],
        ] as $list) {
            foreach (ScriptText::split($list, ',') as $item) {
                $names[] = explode(':', $item)[0];
            }
        }

        return array_values(array_diff(new ScriptExpression($this->code)->names(), $names));
    }

    /**
     * The props it reads.
     *
     * @return list<string>
     */
    public function properties(): array
    {
        preg_match_all('/\bprops\.(\w+)/', $this->code, $names);

        return array_values(array_unique($names[1]));
    }
}
