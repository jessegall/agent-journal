<?php

declare(strict_types=1);

/*
 * Turns each ternary the ternary check finds into a private method named for its value: an if returns the plain branch
 * early, then the work is returned. PHPStan dumps the types of its variables and its value; a place it cannot name or
 * type is listed instead. --apply writes the files; --names=<file> gives a name by hand for a file:line.
 */

require_once __DIR__.'/../../vendor/autoload.php';

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\ParsedFile;

const ROOT = __DIR__.'/../..';

// The PHPStan run that dumps the types, inside the app container, on the files given.
const PHPSTAN = 'sh tools/container-run.sh app -- vendor/bin/phpstan analyse --memory-limit=3G --no-progress --error-format=json';

$isApplying = in_array('--apply', $argv, true);
$listFile = (string) (array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')))[0] ?? '');
$places = placesIn($listFile);
$chosenNames = chosenNamesIn($argv);
$sites = [];
$listed = [];

foreach ($places as $file => $lines) {
    [$found, $skipped] = sitesIn($file, $lines, $chosenNames);
    array_push($sites, ...$found);
    array_push($listed, ...$skipped);
}

$types = dumpedTypesOf($sites);
$written = 0;

foreach (array_unique(array_column($sites, 'file')) as $file) {
    $fileSites = array_values(array_filter($sites, fn (array $site) => $site['file'] === $file));
    [$code, $skipped] = rewritten($file, $fileSites, $types);
    array_push($listed, ...$skipped);

    if ($code !== null && $isApplying) {
        file_put_contents(ROOT.'/'.$file, $code);
        $written++;
    }
}

foreach ($listed as $line) {
    echo $line, "\n";
}

echo count($sites) - count(array_filter($listed, fn (string $line) => str_contains($line, "\ttyped:"))), ' ternaries named in ', $written,
$isApplying ? ' files' : ' files (dry run)', '; ', count($listed), " listed to fix by hand\n";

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
        [$place, $name] = preg_split('/\s+/', trim($line), 2) + [1 => ''];
        $names[$place] = $name;
    }

    return $names;
}

/**
 * The flagged places by file, from a list of file:line lines.
 *
 * @return array<string, list<int>>
 */
function placesIn(string $listFile): array
{
    $places = [];

    foreach (file($listFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        [$file, $number] = explode(':', trim($line));
        $places[$file][] = (int) $number;
    }

    return $places;
}

/**
 * @return list<Node>
 */
function parsed(string $file, string $code): array
{
    return ParsedFile::fromCode($file, $code)->statements;
}

/**
 * The ternaries on the lines that can become a method: their name, variables and where they stand.
 *
 * @param  list<int>  $lines
 * @param  array<string, string>  $chosenNames
 * @return array{list<array<string, mixed>>, list<string>}
 */
function sitesIn(string $file, array $lines, array $chosenNames): array
{
    $code = (string) file_get_contents(ROOT.'/'.$file);
    $finder = new NodeFinder();
    $sites = [];
    $skipped = [];

    foreach ($finder->findInstanceOf(parsed($file, $code), Ternary::class) as $ternary) {
        if (! in_array($ternary->getStartLine(), $lines, true) || isInsideFlagged($ternary, $lines)) {
            continue;
        }

        $place = "{$file}:{$ternary->getStartLine()}";
        $name = $chosenNames[$place] ?? nameOf($ternary);
        $statement = statementOf($ternary);
        $class = classOf($ternary);
        $method = enclosingMethodOf($ternary);

        $reason = match (true) {
            $name === null => 'no name: name it by hand',
            $statement === null => 'not in a statement list: move it by hand',
            $class === null || $method === null => 'not in a class method',
            $finder->findFirstInstanceOf([$ternary], Expr\Assign::class) !== null => 'assigns inside: move it by hand',
            $class->getMethod($name) !== null || isInherited($class, $name) => "a method {$name} already exists: name it by hand",
            default => null,
        };

        if ($reason !== null) {
            $skipped[] = "{$place}\t{$reason}";

            continue;
        }

        $sites[] = [
            'file' => $file,
            'place' => $place,
            'ternary' => $ternary,
            'name' => $name,
            'variables' => variablesIn($ternary),
            'statement' => $statement,
            'isStatic' => $method->isStatic() || isInStaticClosure($ternary),
            'code' => $code,
        ];
    }

    return [
        $sites,
        $skipped,
    ];
}

/**
 * Whether another flagged ternary holds this one: the outer one moves first.
 *
 * @param  list<int>  $lines
 */
function isInsideFlagged(Ternary $ternary, array $lines): bool
{
    for ($node = $ternary->getAttribute('parent'); $node !== null; $node = $node->getAttribute('parent')) {
        if ($node instanceof Ternary && in_array($node->getStartLine(), $lines, true)) {
            return true;
        }
    }

    return false;
}

/**
 * The method's name: the variable it is assigned to, the array key or the named argument it fills.
 */
function nameOf(Ternary $ternary): string|null
{
    $parent = $ternary->getAttribute('parent');

    return match (true) {
        $parent instanceof Expr\Assign && $parent->var instanceof Expr\Variable && is_string($parent->var->name) => $parent->var->name,
        $parent instanceof Node\ArrayItem && $parent->key instanceof Node\Scalar\String_ => camelCase($parent->key->value),
        $parent instanceof Node\Arg && $parent->name !== null => $parent->name->toString(),
        default => null,
    };
}

function camelCase(string $key): string|null
{
    $name = lcfirst(str_replace(' ', '', ucwords(str_replace(['_', '-', '.'], ' ', $key))));

    if (preg_match('/^[a-z][A-Za-z0-9]*$/', $name) === 1) {
        return $name;
    }

    return null;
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
 * The variables the ternary reads from around it, in the order they first appear.
 *
 * @return list<string>
 */
function variablesIn(Ternary $ternary): array
{
    $names = [];

    foreach (new NodeFinder()->findInstanceOf([$ternary], Expr\Variable::class) as $variable) {
        if (is_string($variable->name) && $variable->name !== 'this' && ! isBoundInside($variable, $ternary)) {
            $names[$variable->name] = true;
        }
    }

    return array_keys($names);
}

/**
 * Whether a closure or arrow function inside the ternary binds the variable as its own parameter.
 */
function isBoundInside(Expr\Variable $variable, Ternary $ternary): bool
{
    for ($parent = $variable->getAttribute('parent'); $parent !== null && $parent !== $ternary; $parent = $parent->getAttribute('parent')) {
        if ($parent instanceof Expr\Closure || $parent instanceof Expr\ArrowFunction) {
            foreach ($parent->params as $param) {
                if ($param->var instanceof Expr\Variable && $param->var->name === $variable->name) {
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
            $text = substr($code, $site['ternary']->getStartFilePos(), $site['ternary']->getEndFilePos() - $site['ternary']->getStartFilePos() + 1);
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

/**
 * The file with each site's ternary replaced by a call and its method added at the end of the class, and the sites
 * that could not be typed.
 *
 * @param  list<array<string, mixed>>  $sites
 * @param  array<string, array<string, string>>  $types
 * @return array{string|null, list<string>}
 */
function rewritten(string $file, array $sites, array $types): array
{
    $code = (string) file_get_contents(ROOT.'/'.$file);
    $edits = [];
    $methods = [];
    $imports = [];
    $skipped = [];
    $namesUsed = [];

    foreach ($sites as $site) {
        $siteTypes = $types[$site['place']] ?? [];
        $missing = array_values(array_filter([
            ...$site['variables'],
            '',
        ], fn (string $variable) => ! isset($siteTypes[$variable])));

        if ($missing !== [] || isset($namesUsed[$site['name']])) {
            $skipped[] = $site['place']."\ttyped: ".($missing === [] ? 'the name is used twice' : 'PHPStan gave no type for '.implode(', ', array_map(fn (string $variable) => $variable === '' ? 'the value' : "\${$variable}", $missing)));

            continue;
        }

        $namesUsed[$site['name']] = true;
        $ternary = $site['ternary'];
        $parameters = [];
        $docs = [];

        foreach ($site['variables'] as $variable) {
            [$native, $doc, $classes] = nativeTypeOf($siteTypes[$variable]);
            array_push($imports, ...$classes);
            $parameters[] = "{$native} \${$variable}";

            if ($doc !== null) {
                $docs[] = "@param  {$doc}  \${$variable}";
            }
        }

        [$returnNative, $returnDoc, $returnClasses] = nativeTypeOf($siteTypes['']);
        array_push($imports, ...$returnClasses);

        if ($returnDoc !== null) {
            $docs[] = "@return {$returnDoc}";
        }

        $call = ($site['isStatic'] ? 'self::' : '$this->').$site['name'].'('.implode(', ', array_map(fn (string $variable) => "\${$variable}", $site['variables'])).')';
        $edits[] = [
            $ternary->getStartFilePos(),
            $ternary->getEndFilePos() + 1,
            $call,
        ];
        $methods[] = methodText($site, $code, $parameters, $docs, $returnNative);
    }

    if ($edits === []) {
        return [
            null,
            $skipped,
        ];
    }

    $class = classOf($sites[0]['ternary']);
    $edits[] = [
        $class->getEndFilePos(),
        $class->getEndFilePos(),
        implode('', $methods),
    ];
    usort($edits, fn (array $first, array $second) => $second[0] <=> $first[0]);

    foreach ($edits as [$start, $end, $text]) {
        $code = substr($code, 0, $start).$text.substr($code, $end);
    }

    return [
        withImports($code, array_values(array_unique($imports))),
        $skipped,
    ];
}

/**
 * The private method: an if returns the plain branch early, then the branch that works is returned.
 *
 * @param  array<string, mixed>  $site
 * @param  list<string>  $parameters
 * @param  list<string>  $docs
 */
function methodText(array $site, string $code, array $parameters, array $docs, string $returnNative): string
{
    $ternary = $site['ternary'];
    // The plain branch returns early; where both branches work, they keep the order they were written in.
    $isIfPlain = ! holdsCallWithArguments($ternary->if) || holdsCallWithArguments($ternary->else);
    $plain = $isIfPlain ? $ternary->if : $ternary->else;
    $work = $isIfPlain ? $ternary->else : $ternary->if;
    $condition = $isIfPlain ? textOf($code, $ternary->cond) : negated($code, $ternary->cond);
    $doc = $docs === [] ? '' : "    /**\n".implode('', array_map(fn (string $line) => "     * {$line}\n", $docs))."     */\n";
    $static = $site['isStatic'] ? 'static ' : '';

    return "\n{$doc}    private {$static}function {$site['name']}(".implode(', ', $parameters)."): {$returnNative}\n    {\n"
        ."        if ({$condition}) {\n            return ".oneLevel(textOf($code, $plain)).";\n        }\n\n"
        .'        return '.oneLevel(textOf($code, $work)).";\n    }\n";
}

function holdsCallWithArguments(Expr $value): bool
{
    $found = new NodeFinder()->findFirst([$value], fn (Node $node) => $node instanceof Expr\CallLike
        && ! $node->isFirstClassCallable() && $node->getArgs() !== []);

    return $found !== null;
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
 * The condition turned around, kept in the words it was written in where an operator has an opposite.
 */
function negated(string $code, Expr $condition): string
{
    $opposites = [
        Expr\BinaryOp\Identical::class => '!==',
        Expr\BinaryOp\NotIdentical::class => '===',
        Expr\BinaryOp\Equal::class => '!=',
        Expr\BinaryOp\NotEqual::class => '==',
        Expr\BinaryOp\Smaller::class => '>=',
        Expr\BinaryOp\SmallerOrEqual::class => '>',
        Expr\BinaryOp\Greater::class => '<=',
        Expr\BinaryOp\GreaterOrEqual::class => '<',
    ];

    if (isset($opposites[$condition::class])) {
        return textOf($code, $condition->left).' '.$opposites[$condition::class].' '.textOf($code, $condition->right);
    }

    // Both sides turned around, so the condition reads plainly: not (a and b) is (not a) or (not b).
    if ($condition instanceof Expr\BinaryOp\BooleanAnd || $condition instanceof Expr\BinaryOp\BooleanOr) {
        $joiner = $condition instanceof Expr\BinaryOp\BooleanAnd ? ' || ' : ' && ';

        $sides = array_map(
            fn (Expr $side) => $side instanceof Expr\BinaryOp\BooleanAnd || $side instanceof Expr\BinaryOp\BooleanOr
                ? '('.negated($code, $side).')'
                : negated($code, $side),
            [$condition->left, $condition->right],
        );

        return implode($joiner, $sides);
    }

    if ($condition instanceof Expr\BooleanNot) {
        return textOf($code, $condition->expr);
    }

    $isSingle = $condition instanceof Expr\Variable || $condition instanceof Expr\PropertyFetch
        || $condition instanceof Expr\MethodCall || $condition instanceof Expr\StaticCall || $condition instanceof Expr\FuncCall
        || $condition instanceof Expr\Instanceof_ || $condition instanceof Expr\NullsafePropertyFetch;

    if ($isSingle) {
        return '! '.textOf($code, $condition);
    }

    return '! ('.textOf($code, $condition).')';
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
    $described = (string) preg_replace('/\b[A-Z]\w* of ([\w\\\\]+) \([^()]*\)/', '$1', $described);
    // A subtracted type, such as mixed~false, is no type a doc comment can write: its base stands for it.
    $described = (string) preg_replace('/~(\([^()]*(?:\([^()]*\)[^()]*)*\)|[\w\\\\]+)/', '', $described);
    $natives = [];
    preg_match_all('/\\\\?[A-Z][A-Za-z0-9_]*(?:\\\\[A-Za-z0-9_]+)+/', $described, $named);
    $classes = array_map(fn (string $class) => ltrim($class, '\\'), $named[0]);

    foreach (unionParts($described) as $part) {
        $part = (string) preg_replace('/^(static|\$this)\((.+)\)$/', '$2', $part);
        $base = (string) preg_replace('/[<{(].*$/s', '', $part);

        $native = match (true) {
            $part === 'null' => 'null',
            preg_match('/^(int|positive-int|negative-int|non-negative-int|non-positive-int|-?\d+)$/', $base) === 1 => 'int',
            $base === 'float' || preg_match('/^-?\d+\.\d+$/', $base) === 1 => 'float',
            preg_match('/^(string|non-empty-string|non-falsy-string|numeric-string|literal-string|lowercase-string|class-string|truthy-string)$/', $base) === 1, str_starts_with($part, "'") => 'string',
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
    $plainParts = array_values(array_unique(array_map(
        fn (string $part) => literalTypeOf($part) ?? scalarTypeOf($part) ?? docOf($part),
        unionParts($described),
    )));
    $plainDescription = implode('|', $plainParts);
    $doc = $plainDescription === $nativeText || $nativeText === 'mixed' ? null : $plainDescription;

    return [
        $nativeText,
        $doc,
        $classes,
    ];
}

/**
 * The native type of a literal, such as string for 'Edit'; none for anything else.
 */
function literalTypeOf(string $part): string|null
{
    return match (true) {
        str_starts_with($part, "'") => 'string',
        preg_match('/^-?\\d+$/', $part) === 1 => 'int',
        default => null,
    };
}

/**
 * The plain scalar a refined one comes down to, such as string for non-empty-string or int for int<0, max>; a doc
 * comment keeps only what the native type cannot say.
 */
function scalarTypeOf(string $part): string|null
{
    $base = (string) preg_replace('/<.*$/s', '', $part);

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
    $parts = explode('\\', $class);

    return end($parts);
}

/**
 * The parts of a union, split only at its top level.
 *
 * @return list<string>
 */
function unionParts(string $described): array
{
    $parts = [];
    $depth = 0;
    $current = '';

    foreach (str_split($described) as $character) {
        $depth += match ($character) {
            '<', '{', '(' => 1,
            '>', '}', ')' => -1,
            default => 0,
        };

        if ($character === '|' && $depth === 0) {
            $parts[] = trim($current);
            $current = '';

            continue;
        }

        $current .= $character;
    }

    $parts[] = trim($current);

    return $parts;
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
