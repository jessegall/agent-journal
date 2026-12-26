<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * A piece of TypeScript in a template, such as a bound value or a listener, and the names it uses.
 *
 * @phpstan-type ScriptToken array{string, string, int}
 */
final readonly class ScriptExpression
{
    private const string TOKEN = '~/\*.*?\*/|//[^\n]*|(?<text>\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*")'
        .'|(?<template>`(?:\\\\.|[^`\\\\])*`)|(?<name>[A-Za-z_$][\w$]*)|(?<number>\d[\w.]*)|(?<sign>=>|\?\.|\.\.\.|[^\s\w])~s';

    /**
     * The words of the language and what every template can use.
     */
    private const array KNOWN = [
        'true',
        'false',
        'null',
        'undefined',
        'typeof',
        'instanceof',
        'in',
        'of',
        'new',
        'void',
        'as',
        'const',
        'let',
        'return',
        'if',
        'else',
        'Math',
        'Number',
        'String',
        'Boolean',
        'Array',
        'Object',
        'JSON',
        'Date',
        '$event',
        '$slots',
        '$attrs',
        '$emit',
    ];

    public function __construct(public string $code) {}

    /**
     * The names the code takes from what is around it, each once.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $tokens = $this->tokens();
        $names = [];

        foreach ($tokens as $position => [$type, $written]) {
            if ($type === 'template') {
                array_push($names, ...self::namesInTemplate($written));
            }

            if ($type === 'name' && ! self::isMember($tokens, $position) && ! self::isKey($tokens, $position)) {
                $names[] = $written;
            }
        }

        return array_values(array_unique(array_diff($names, self::KNOWN, self::parametersIn($tokens))));
    }

    /**
     * Whether the code reads a field of the value without asking whether it is there.
     */
    public function reads(string $name): bool
    {
        return preg_match('/(?<![\w$.])'.preg_quote($name, '/').'!?\.(?!\.)/', $this->code) === 1;
    }

    /**
     * The arguments of calls to the given name, by the offset of the name in the script.
     *
     * @return array<int, list<string>>
     */
    public function callsTo(string $name): array
    {
        $tokens = $this->tokens();
        $calls = [];

        foreach ($tokens as $position => [$type, $written, $offset]) {
            $next = $position + 1;

            if ($type !== 'name' || $name !== $written || ! self::isTokenOneOf($tokens, $next, ['('])) {
                continue;
            }

            $arguments = ScriptText::within($this->code, $tokens[$next][2]);

            if ($arguments !== null) {
                $calls[$offset] = ScriptText::split($arguments, ',');
            }
        }

        return $calls;
    }

    /**
     * The type, text and offset of each token.
     *
     * @return list<ScriptToken>
     */
    private function tokens(): array
    {
        preg_match_all(self::TOKEN, $this->code, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL | PREG_OFFSET_CAPTURE);

        $tokens = [];

        foreach ($matches as $match) {
            $type = array_find_key(
                $match,
                static fn (array $token, int|string $group): bool => is_string($group) && $token[0] !== null,
            );

            if (is_string($type)) {
                $tokens[] = [$type, ...$match[0]];
            }
        }

        return $tokens;
    }

    /**
     * @param  string  $template
     * @return list<string>
     */
    private static function namesInTemplate(string $template): array
    {
        preg_match_all('/\$\{([^{}]*)\}/', $template, $values);

        return array_merge([], ...array_map(static fn (string $value): array => new self($value)->names(), $values[1]));
    }

    /**
     * Whether the name is a field of what stands before it.
     *
     * @param  list<ScriptToken>  $tokens
     * @param  int  $position
     * @return bool
     */
    private static function isMember(array $tokens, int $position): bool
    {
        return self::isTokenOneOf($tokens, $position - 1, ['.', '?.']);
    }

    /**
     * Whether a token stands at the position and is written as one of the texts.
     *
     * @param  list<ScriptToken>  $tokens
     * @param  int  $position
     * @param  list<string>  $texts
     * @return bool
     */
    private static function isTokenOneOf(array $tokens, int $position, array $texts): bool
    {
        return isset($tokens[$position]) && in_array($tokens[$position][1], $texts, true);
    }

    /**
     * Whether the name is the key of an item of an object.
     *
     * @param  list<ScriptToken>  $tokens
     * @param  int  $position
     * @return bool
     */
    private static function isKey(array $tokens, int $position): bool
    {
        return self::isTokenOneOf($tokens, $position + 1, [':']) && self::isTokenOneOf($tokens, $position - 1, [
            '{',
            ',',
        ]);
    }

    /**
     * The parameters of the functions the code writes itself.
     *
     * @param  list<ScriptToken>  $tokens
     * @return list<string>
     */
    private static function parametersIn(array $tokens): array
    {
        $parameters = [];

        foreach ($tokens as $arrow => [, $written]) {
            if ($written !== '=>') {
                continue;
            }

            $position = $arrow - 1;
            $isList = $tokens[$position][1] === ')';

            do {
                if ($tokens[$position][0] === 'name') {
                    $parameters[] = $tokens[$position][1];
                }

                $position--;
            } while ($isList && $position >= 0 && $tokens[$position][1] !== '(');
        }

        return $parameters;
    }
}
