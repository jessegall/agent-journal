<?php

declare(strict_types=1);

/*
 * What the tools that move code into a private method share: the places and names given by hand, parsing, where a
 * node stands, the variables it reads, the types PHPStan dumps for them, and those types written as PHP and as docs.
 */

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\ParsedFile;

const ROOT = __DIR__.'/../..';

// The PHPStan run that dumps the types, inside the app container, on the files given.
const PHPSTAN = 'sh tools/container-run.sh app -- vendor/bin/phpstan analyse --memory-limit=3G --no-progress --error-format=json';

/**
 * The names chosen by hand, by file:line, from the file --names gives: lines of "<file>:<line> <name>".
 *
 * @param  list<string>  $arguments
 * @return array<string, string>
 */
function chosenNamesIn(array $arguments): array
{
    $option = array_values(array_filter($arguments, fn (string $argument) => str_starts_with($argument, '--names=')));
    $names = [];

    if ($option === []) {
        return [];
    }

    $lines = file(substr($option[0], strlen('--names=')), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

    foreach ($lines as $line) {
        [$location, $name] = preg_split('/\s+/', trim($line), 2) + [1 => ''];
        $names[$location] = $name;
    }

    return $names;
}

/**
 * The flagged places by file, from a list of file:line lines.
 *
 * @return array<string, list<int>>
 */
function locationsIn(string $listFile): array
{
    $locations = [];

    foreach (file($listFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        [$file, $number] = explode(':', trim($line));
        $locations[$file][] = (int) $number;
    }

    return $locations;
}

/**
 * @return list<Node>
 */
function parsed(string $file, string $code): array
{
    return ParsedFile::fromCode($file, $code)->statements;
}

/**
 * The statement in a list of statements that holds the node, where a dump can go before it.
 */
function statementOf(Node $node): Stmt|null
{
    for ($child = $node, $parent = $node->getAttribute('parent'); $parent !== null; $child = $parent, $parent = $parent->getAttribute('parent')) {
        if ($parent instanceof Expr\ArrowFunction) {
            return null;
        }

        $isListed = $child instanceof Stmt && property_exists($parent, 'stmts') && is_array($parent->stmts)
            && in_array($child, $parent->stmts, true);

        if ($isListed && ! $child instanceof Stmt\ElseIf_ && ! $child instanceof Stmt\Else_) {
            return $child;
        }
    }

    return null;
}

/**
 * Whether the class has the method from a parent, such as a form request's after() hook.
 */
function isInherited(Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class, string $name): bool
{
    $type = $class->namespacedName?->toString();

    return $type !== null && class_exists($type) && method_exists($type, $name);
}

function classOf(Node $node): Stmt\Class_|Stmt\Trait_|Stmt\Enum_|null
{
    for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
        if ($parent instanceof Stmt\Class_ || $parent instanceof Stmt\Trait_ || $parent instanceof Stmt\Enum_) {
            return $parent;
        }
    }

    return null;
}

function enclosingMethodOf(Node $node): Stmt\ClassMethod|null
{
    for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
        if ($parent instanceof Stmt\ClassMethod) {
            return $parent;
        }
    }

    return null;
}

function isInStaticClosure(Node $node): bool
{
    for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
        if (($parent instanceof Expr\Closure || $parent instanceof Expr\ArrowFunction) && $parent->static) {
            return true;
        }
    }

    return false;
}

/**
 * The variables the node reads from around it, in the order they first appear.
 *
 * @return list<string>
 */
function variablesIn(Node $node): array
{
    $names = [];

    foreach (new NodeFinder()->findInstanceOf([$node], Expr\Variable::class) as $variable) {
        if (is_string($variable->name) && $variable->name !== 'this' && ! isBoundInside($variable, $node)) {
            $names[$variable->name] = true;
        }
    }

    return array_keys($names);
}

/**
 * Whether a closure or arrow function inside the node binds the variable as its own parameter.
 */
function isBoundInside(Expr\Variable $variable, Node $node): bool
{
    for ($parent = $variable->getAttribute('parent'); $parent !== null && $parent !== $node; $parent = $parent->getAttribute('parent')) {
        if ($parent instanceof Expr\Closure || $parent instanceof Expr\ArrowFunction) {
            foreach ($parent->params as $parameter) {
                if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $variable->name) {
                    return true;
                }
            }
        }
    }

    return false;
}

/**
 * The types PHPStan dumps for each site's variables and value, by site place and then variable name, the value under
 * the empty name.
 *
 * @param  list<array<string, mixed>>  $sites
 * @return array<string, array<string, string>>
 */
function dumpedTypesOf(array $sites): array
{
    $originals = [];
    $markers = [];

    foreach (array_unique(array_column($sites, 'file')) as $file) {
        $code = (string) file_get_contents(ROOT.'/'.$file);
        $originals[$file] = $code;
        $insertions = [];

        foreach ($sites as $index => $site) {
            if ($site['file'] !== $file) {
                continue;
            }

            $statement = $site['statement'];
            $indent = indentAt($code, $statement->getStartFilePos());
            $text = substr($code, $site['node']->getStartFilePos(), $site['node']->getEndFilePos() - $site['node']->getStartFilePos() + 1);
            $dumps = '';

            foreach ([
                ...$site['variables'],
                '',
            ] as $variable) {
                $dumped = $variable === '' ? "({$text})" : "\${$variable}";
                $dumps .= "/* type-dump {$index} {$variable} */ \\PHPStan\\dumpType({$dumped});\n{$indent}";
            }

            $insertions[$statement->getStartFilePos()] = ($insertions[$statement->getStartFilePos()] ?? '').$dumps;
        }

        krsort($insertions);

        foreach ($insertions as $position => $dumps) {
            $code = substr($code, 0, $position).$dumps.substr($code, $position);
        }

        foreach (explode("\n", $code) as $number => $line) {
            if (preg_match('#/\* type-dump (\d+) (\w*) \*/#', $line, $match) === 1) {
                $markers[$file][$number + 1] = [
                    (int) $match[1],
                    $match[2],
                ];
            }
        }

        file_put_contents(ROOT.'/'.$file, $code);
    }

    try {
        $output = (string) shell_exec('cd '.escapeshellarg(ROOT).' && '.PHPSTAN.' '.implode(' ', array_map('escapeshellarg', array_keys($originals))).' 2>/dev/null');
    } finally {
        foreach ($originals as $file => $code) {
            file_put_contents(ROOT.'/'.$file, $code);
        }
    }

    $report = json_decode(substr($output, (int) strpos($output, '{')), true) ?: [];

    if (! isset($report['files'])) {
        fwrite(STDERR, "PHPStan gave no report:\n".substr($output, 0, 2000)."\n");
    }
    $types = [];

    foreach ($report['files'] ?? [] as $path => $found) {
        $file = str_replace('/app/', '', $path);

        foreach ($found['messages'] as $message) {
            if (! str_starts_with($message['message'], 'Dumped type: ') || ! isset($markers[$file][$message['line']])) {
                continue;
            }

            [$index, $variable] = $markers[$file][$message['line']];
            $types[$sites[$index]['place']][$variable] = substr($message['message'], strlen('Dumped type: '));
        }
    }

    return $types;
}

function indentAt(string $code, int $position): string
{
    $lineStart = (int) strrpos(substr($code, 0, $position), "\n") + 1;

    return (string) preg_replace('/\S.*$/s', '', substr($code, $lineStart, $position - $lineStart));
}

function textOf(string $code, Node $node): string
{
    return substr($code, $node->getStartFilePos(), $node->getEndFilePos() - $node->getStartFilePos() + 1);
}

/**
 * The text moved into the method, its continuation lines indented for the method body.
 */
function oneLevel(string $text): string
{
    $lines = explode("\n", $text);

    if (count($lines) === 1) {
        return $text;
    }

    $indents = array_map(fn (string $line) => strlen($line) - strlen(ltrim($line)), array_filter(array_slice($lines, 1), fn (string $line) => trim($line) !== ''));
    $least = $indents === [] ? 0 : min($indents);

    return implode("\n", [
        $lines[0],
        ...array_map(fn (string $line) => '            '.substr($line, $least), array_slice($lines, 1)),
    ]);
}

/**
 * The native type PHPStan's description comes down to, its doc type when the native one says less, and the classes
 * it names.
 *
 * @return array{string, string|null, list<string>}
 */
function nativeTypeOf(string $described): array
{
    // A method's template type, such as TModel of Model (method ...), is written as its bound.
    $described = (string) preg_replace('/\b[A-Z]\w* of ([\w\\\\]+) \((?:[^()]|\(\))*\)/', '$1', $described);
    // A subtracted type, such as mixed~false, is no type a doc comment can write: its base stands for it.
    $described = (string) preg_replace('/~(\([^()]*(?:\([^()]*\)[^()]*)*\)|[\w\\\\]+)/', '', $described);
    $natives = [];
    preg_match_all('/\\\\?[A-Z][A-Za-z0-9_]*(?:\\\\[A-Za-z0-9_]+)+/', $described, $named);
    $classes = array_map(fn (string $class) => ltrim($class, '\\'), $named[0]);

    foreach (unionPieces($described) as $piece) {
        $piece = (string) preg_replace('/^(static|\$this)\((.+)\)$/', '$2', $piece);
        $base = (string) preg_replace('/[<{(].*$/s', '', $piece);

        $native = match (true) {
            $piece === 'null' => 'null',
            preg_match('/^(int|positive-int|negative-int|non-negative-int|non-positive-int|-?\d+)$/', $base) === 1 => 'int',
            $base === 'float' || preg_match('/^-?\d+\.\d+$/', $base) === 1 => 'float',
            preg_match('/^(string|non-empty-string|non-falsy-string|numeric-string|literal-string|lowercase-string|class-string|truthy-string)$/', $base) === 1, str_starts_with($piece, "'") => 'string',
            in_array($base, ['bool', 'true', 'false'], true) => $base,
            in_array($base, ['array', 'list', 'non-empty-array', 'non-empty-list'], true) => 'array',
            in_array($base, ['mixed', 'object', 'callable', 'iterable', 'void', 'never'], true) => $base,
            $base === 'Closure' => 'Closure',
            preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_\\\\]*$/', $base) === 1 => ltrim($base, '\\'),
            default => 'mixed',
        };

        if (str_contains($native, '\\') || ctype_upper($native[0])) {
            $classes[] = $native;
            $native = shortName($native);
        }

        $natives[$native] = true;
    }

    $names = array_keys($natives);

    if (isset($natives['mixed'])) {
        $names = ['mixed'];
    }

    if (isset($natives['bool']) || isset($natives['true'], $natives['false'])) {
        $names = [
            ...array_values(array_diff($names, ['true', 'false', 'bool'])),
            'bool',
        ];
    }

    $nativeText = implode('|', $names);
    // A choice of literals, such as 'Edit'|'Write', says no more than its native type for a method's own result.
    $plainPieces = array_values(array_unique(array_map(
        fn (string $piece) => literalTypeOf($piece) ?? scalarTypeOf($piece) ?? docOf($piece),
        unionPieces($described),
    )));
    $plainDescription = implode('|', $plainPieces);
    $documentation = $plainDescription === $nativeText || $nativeText === 'mixed' ? null : $plainDescription;

    return [
        $nativeText,
        $documentation,
        $classes,
    ];
}

/**
 * The native type of a literal, such as string for 'Edit'; none for anything else.
 */
function literalTypeOf(string $piece): string|null
{
    return match (true) {
        str_starts_with($piece, "'") => 'string',
        preg_match('/^-?\\d+$/', $piece) === 1 => 'int',
        default => null,
    };
}

/**
 * The plain scalar a refined one comes down to, such as string for non-empty-string or int for int<0, max>; a doc
 * comment keeps only what the native type cannot say.
 */
function scalarTypeOf(string $piece): string|null
{
    $base = (string) preg_replace('/<.*$/s', '', $piece);

    return match (true) {
        preg_match('/^(int|positive-int|negative-int|non-negative-int|non-positive-int)$/', $base) === 1 => 'int',
        preg_match('/^(non-empty-string|non-falsy-string|numeric-string|literal-string|lowercase-string|truthy-string)$/', $base) === 1 => 'string',
        default => null,
    };
}

/**
 * The described type with each class written by its short name, as the file imports it.
 */
function docOf(string $described): string
{
    return (string) preg_replace_callback('/\\\\?[A-Z][A-Za-z0-9_]*(\\\\[A-Za-z0-9_]+)+/', fn (array $match) => shortName($match[0]), $described);
}

function shortName(string $class): string
{
    $pieces = explode('\\', $class);

    return end($pieces);
}

/**
 * The parts of a union, split only at its top level.
 *
 * @return list<string>
 */
function unionPieces(string $described): array
{
    $pieces = [];
    $depth = 0;
    $current = '';

    foreach (str_split($described) as $character) {
        $depth += match ($character) {
            '<', '{', '(' => 1,
            '>', '}', ')' => -1,
            default => 0,
        };

        if ($character === '|' && $depth === 0) {
            $pieces[] = trim($current);
            $current = '';

            continue;
        }

        $current .= $character;
    }

    $pieces[] = trim($current);

    return $pieces;
}

/**
 * The code with an import for each class it now names by its short name and does not import or declare yet.
 *
 * @param  list<string>  $classes
 */
function withImports(string $code, array $classes): string
{
    preg_match('/^namespace ([^;]+);/m', $code, $namespace);
    preg_match_all('/^use ([\w\\\\]+)(?: as (\w+))?;/m', $code, $uses, PREG_SET_ORDER);
    $imported = [];

    foreach ($uses as $use) {
        $imported[$use[2] ?? shortName($use[1])] = $use[1];
    }

    $additions = [];

    foreach ($classes as $class) {
        $short = shortName($class);
        $isSameNamespace = ($namespace[1] ?? '').'\\'.$short === $class;

        if (! isset($imported[$short]) && ! $isSameNamespace && ! in_array($class, ['Closure'], true) || $class === 'Closure' && ! isset($imported['Closure'])) {
            $additions[] = "use {$class};\n";
            $imported[$short] = $class;
        }
    }

    if ($additions === []) {
        return $code;
    }

    $position = $uses === [] ? strpos($code, "\n", (int) strpos($code, 'namespace ')) + 1 : strpos($code, $uses[0][0]);

    return substr($code, 0, (int) $position).($uses === [] ? "\n" : '').implode('', $additions).substr($code, (int) $position);
}
