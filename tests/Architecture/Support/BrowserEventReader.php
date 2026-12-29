<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\ParsedFile;

/**
 * Reads what a script file listens for and whispers, with what each call's arguments hold: a written name, a constant,
 * an import, a parameter of the function around the call, or something made while the script runs.
 */
final readonly class BrowserEventReader
{
    /**
     * A comment or a text of the script; a text in quotes never runs over a line.
     */
    private const string COMMENT_OR_TEXT = '~//[^\n]*|/\*.*?\*/|"(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\'|`(?:\\\\.|[^`\\\\])*`~s';

    /**
     * A call by name, its type arguments skipped, with the name captured and the dot before it.
     */
    private const string CALL = '~(?:(\.)|(?<![\w$.]))([A-Za-z_$][\w$]*)\s*(?:<(?:[^<>()]|<(?:[^<>()]|<[^<>()]*>)*>)*>)?\s*\(~';

    private const string FUNCTION_NAMED = '~\bfunction\s+([\w$]+)\s*(?:<(?:[^<>()]|<[^<>()]*>)*>)?\s*\(~';

    private const string ARROW_NAMED = '~\bconst\s+([\w$]+)\s*=\s*(?:async\s+)?\(~';

    /**
     * A function that goes over a list, with the list and the name it gives each item.
     */
    private const string EACH = '~\b([\w$]+)\s*(?:\?\.|\.)\s*(?:forEach|map|flatMap)\s*\(\s*(?:async\s+)?\(?\s*([\w$]+)[^()=]*\)?\s*=>~';

    private const string IMPORT = '~\bimport\s+(?:type\s+)?\{([^}]*)\}\s*from\s*["\']([^"\']+)["\']~';

    private const string CONSTANT = '~^[ \t]*(?:export\s+)?const\s+([\w$]+)\s*(?::\s*string\s*)?=\s*(["\'])([^"\'\n]*)\2\s*;~m';

    /**
     * The comment that says which value the server sends the names in.
     */
    private const string SERVER_NAMED = '~The server names these: (\w+)::\$(\w+)~';

    /**
     * The facts of one script file: its constants and the calls that may listen or whisper.
     *
     * @return array<string, mixed>
     */
    public static function factsOf(ParsedFile $file, string $path): array
    {
        $constants = [];
        $calls = [];

        foreach (ScriptBlockReader::scriptsOf($file) as [$script, $offset]) {
            $line = substr_count(substr($file->code, 0, $offset), "\n");
            $read = self::readScript($script, $line, $path);
            $constants = array_replace($constants, $read['constants']);
            array_push($calls, ...$read['calls']);
        }

        return ['type' => 'script', 'path' => $path, 'constants' => $constants, 'calls' => $calls];
    }

    /**
     * @return array{constants: array<string, array{string, string}>, calls: list<array<string, mixed>>}
     */
    private static function readScript(string $script, int $firstLine, string $path): array
    {
        $code = (string) preg_replace_callback(self::COMMENT_OR_TEXT, self::withoutComment(...), $script);
        $mask = (string) preg_replace_callback(self::COMMENT_OR_TEXT, self::masked(...), $script);
        $lineOf = static fn (int $at): int => $firstLine + substr_count(substr($code, 0, $at), "\n") + 1;

        $context = [
            'constants' => self::constantsOf($code, $lineOf, $path),
            'imports' => self::importsOf($code),
            'functions' => self::functionsOf($code, $mask),
            'lists' => self::listsOf($code, $mask),
        ];

        preg_match_all(self::CALL, $mask, $found, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        $calls = [];

        foreach ($found as $match) {
            [$whole, $start] = $match[0];
            $isMethod = $match[1][0] === '.';
            $callee = $match[2][0];

            if ($isMethod && ! in_array($callee, ['listen', 'listenForWhisper', 'whisper'], true)) {
                continue;
            }

            if (preg_match('~\bfunction\s+$~', substr($mask, 0, $start)) === 1) {
                continue;
            }

            $arguments = self::argumentsAt($code, $mask, $start + strlen($whole) - 1);

            if ($arguments === []) {
                continue;
            }

            $lineStart = (int) strrpos(substr($script, 0, $start), "\n");

            $calls[] = [
                'callee' => $callee,
                'isMethod' => $isMethod,
                'location' => $path.':'.$lineOf($start),
                'imported' => $context['imports'][$callee] ?? null,
                'arguments' => array_map(
                    static fn (string $argument): array => self::valueOf($argument, $start, $context, $path, $lineOf($start)),
                    $arguments,
                ),
                'server' => self::serverNameAbove(substr($script, 0, $lineStart)),
            ];
        }

        return ['constants' => $context['constants'], 'calls' => $calls];
    }

    /**
     * @param  array{0: string}  $match
     */
    private static function withoutComment(array $match): string
    {
        return str_starts_with($match[0], '/') ? self::blank($match[0]) : $match[0];
    }

    /**
     * @param  array{0: string}  $match
     */
    private static function masked(array $match): string
    {
        if (str_starts_with($match[0], '/')) {
            return self::blank($match[0]);
        }

        return $match[0][0].self::blank(substr($match[0], 1, -1)).$match[0][0];
    }

    private static function blank(string $text): string
    {
        return (string) preg_replace('~[^\n]~', ' ', $text);
    }

    /**
     * The "Class::property" of the comment right above the line, or none.
     */
    private static function serverNameAbove(string $before): string|null
    {
        $lines = explode("\n", $before);

        while ($lines !== []) {
            $line = trim((string) array_pop($lines));

            if (! str_starts_with($line, '//') && ! str_starts_with($line, '*') && ! str_starts_with($line, '/*')) {
                return null;
            }

            if (preg_match(self::SERVER_NAMED, $line, $found) === 1) {
                return "{$found[1]}::{$found[2]}";
            }
        }

        return null;
    }

    /**
     * @param  callable(int): int  $lineOf
     * @return array<string, array{string, string}> each constant text with where it is written
     */
    private static function constantsOf(string $code, callable $lineOf, string $path): array
    {
        preg_match_all(self::CONSTANT, $code, $found, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        $constants = [];

        foreach ($found as $match) {
            $constants[$match[1][0]] = [$match[3][0], $path.':'.$lineOf($match[1][1])];
        }

        return $constants;
    }

    /**
     * @return array<string, array{string, string}> the module and the name there, by the name used here
     */
    private static function importsOf(string $code): array
    {
        preg_match_all(self::IMPORT, $code, $found, PREG_SET_ORDER);

        $imports = [];

        foreach ($found as [, $names, $module]) {
            foreach (explode(',', $names) as $name) {
                $parts = preg_split('~\s+as\s+~', (string) preg_replace('~^\s*type\s+~', '', trim($name))) ?: [];
                $original = trim($parts[0] ?? '');

                if ($original !== '') {
                    $imports[trim($parts[1] ?? $original)] = [$module, $original];
                }
            }
        }

        return $imports;
    }

    /**
     * Every named function with where its body starts and ends and the names of its parameters.
     *
     * @return list<array{name: string, start: int, end: int, parameters: list<array{string, string|null}>}>
     */
    private static function functionsOf(string $code, string $mask): array
    {
        $functions = [];

        foreach ([self::FUNCTION_NAMED, self::ARROW_NAMED] as $pattern) {
            preg_match_all($pattern, $mask, $found, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

            foreach ($found as $match) {
                $open = $match[0][1] + strlen($match[0][0]) - 1;
                $close = self::closingOf($mask, $open);
                $body = strpos($mask, '{', $close);

                if ($body === false) {
                    continue;
                }

                $functions[] = [
                    'name' => $match[1][0],
                    'start' => $open,
                    'end' => self::closingOf($mask, $body),
                    'parameters' => self::parametersOf(self::argumentsAt($code, $mask, $open)),
                ];
            }
        }

        return $functions;
    }

    /**
     * Each parameter's name, and for a destructured object each name with the key it is taken from.
     *
     * @param  list<string>  $parameters
     * @return list<array{string, string|null}>
     */
    private static function parametersOf(array $parameters): array
    {
        $names = [];

        foreach ($parameters as $position => $parameter) {
            if (str_starts_with($parameter, '{')) {
                $inside = substr($parameter, 1, (int) strpos($parameter, '}') - 1);

                foreach (explode(',', $inside) as $part) {
                    [$key, $name] = array_pad(explode(':', $part, 2), 2, $part);

                    $names[] = [trim(explode('=', $name)[0]), "{$position}:".trim(explode('=', $key)[0])];
                }

                continue;
            }

            preg_match('~^\.{0,3}([\w$]+)~', $parameter, $found);

            $names[] = [$found[1] ?? '', (string) $position];
        }

        return $names;
    }

    /**
     * The places where a list is gone over, with the name each item has there.
     *
     * @return list<array{item: string, list: string, start: int, end: int}>
     */
    private static function listsOf(string $code, string $mask): array
    {
        preg_match_all(self::EACH, $mask, $found, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        $lists = [];

        foreach ($found as $match) {
            $open = $match[0][1] + (int) strpos($match[0][0], '(');

            $lists[] = [
                'item' => $match[2][0],
                'list' => $match[1][0],
                'start' => $open,
                'end' => self::closingOf($mask, $open),
            ];
        }

        return $lists;
    }

    private static function closingOf(string $mask, int $open): int
    {
        $depth = 0;
        $length = strlen($mask);

        for ($at = $open; $at < $length; $at++) {
            $depth += (int) str_contains('({[', $mask[$at]) - (int) str_contains(')}]', $mask[$at]);

            if ($depth === 0) {
                return $at;
            }
        }

        return $length;
    }

    /**
     * The arguments of the call whose bracket opens at the place, each as written.
     *
     * @return list<string>
     */
    private static function argumentsAt(string $code, string $mask, int $open): array
    {
        $close = self::closingOf($mask, $open);
        $depth = 0;
        $from = $open + 1;
        $arguments = [];

        for ($at = $from; $at < $close; $at++) {
            $depth += (int) str_contains('({[<', $mask[$at]) - (int) str_contains(')}]', $mask[$at]);
            $depth -= (int) ($mask[$at] === '>' && $mask[$at - 1] !== '=');

            if ($depth <= 0 && $mask[$at] === ',') {
                $arguments[] = trim(substr($code, $from, $at - $from));
                $from = $at + 1;
            }
        }

        $arguments[] = trim(substr($code, $from, max(0, $close - $from)));

        return array_values(array_filter($arguments, static fn (string $argument): bool => $argument !== ''));
    }

    /**
     * What one argument holds: a name, an import, a parameter, a list, an object, or nothing that can be told.
     *
     * @param  array{constants: array<string, array{string, string}>, imports: array<string, array{string, string}>, functions: list<array{name: string, start: int, end: int, parameters: list<array{string, string|null}>}>, lists: list<array{item: string, list: string, start: int, end: int}>}  $context
     * @return array<string, mixed>
     */
    private static function valueOf(string $argument, int $at, array $context, string $path, int $line): array
    {
        if (preg_match('~^(["\'`])((?:(?!\1)[^\n])*)\1$~', $argument, $text) === 1 && ! str_contains($text[2], '${')) {
            return ['type' => 'name', 'name' => $text[2], 'location' => "{$path}:{$line}"];
        }

        if (str_starts_with($argument, '[')) {
            $items = self::argumentsAt($argument, $argument, 0);

            return [
                'type' => 'list',
                'items' => array_map(
                    static fn (string $item): array => self::valueOf($item, $at, $context, $path, $line),
                    $items,
                ),
            ];
        }

        if (str_starts_with($argument, '{')) {
            $keys = [];

            foreach (self::argumentsAt($argument, $argument, 0) as $entry) {
                [$key, $value] = array_pad(explode(':', $entry, 2), 2, $entry);
                $keys[trim($key)] = self::valueOf(trim($value), $at, $context, $path, $line);
            }

            return ['type' => 'object', 'keys' => $keys];
        }

        if (preg_match('~^[A-Za-z_$][\w$]*$~', $argument) === 1) {
            return self::namedValueOf($argument, $at, $context) ?? ['type' => 'unknown', 'text' => $argument];
        }

        return ['type' => 'unknown', 'text' => $argument];
    }

    /**
     * @param  array{constants: array<string, array{string, string}>, imports: array<string, array{string, string}>, functions: list<array{name: string, start: int, end: int, parameters: list<array{string, string|null}>}>, lists: list<array{item: string, list: string, start: int, end: int}>}  $context
     * @return array<string, mixed>|null
     */
    private static function namedValueOf(string $name, int $at, array $context): array|null
    {
        foreach ($context['lists'] as $list) {
            if ($list['item'] === $name && $list['start'] < $at && $at < $list['end']) {
                $name = $list['list'];
            }
        }

        $around = array_filter(
            $context['functions'],
            static fn (array $function): bool => $function['start'] < $at && $at < $function['end'],
        );

        usort($around, static fn (array $one, array $other): int => $other['start'] <=> $one['start']);

        foreach ($around as $function) {
            foreach ($function['parameters'] as [$parameter, $place]) {
                if ($parameter === $name) {
                    return ['type' => 'parameter', 'function' => $function['name'], 'place' => $place];
                }
            }
        }

        if (isset($context['constants'][$name])) {
            [$value, $location] = $context['constants'][$name];

            return ['type' => 'name', 'name' => $value, 'location' => $location];
        }

        if (isset($context['imports'][$name])) {
            [$module, $original] = $context['imports'][$name];

            return ['type' => 'import', 'module' => $module, 'name' => $original];
        }

        return null;
    }
}
