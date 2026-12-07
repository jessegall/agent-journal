<?php

declare(strict_types=1);

/*
 * Turns each ternary the ternary check finds into a private method named for its value: an if returns the plain branch
 * early, then the work is returned. PHPStan dumps the types of its variables and its value; a place it cannot name or
 * type is listed instead. --apply writes the files; --names=<file> gives a name by hand for a file:line.
 */

require_once __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/method-extraction.php';

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Ternary;
use PhpParser\NodeFinder;

$isApplying = in_array('--apply', $argv, true);
$listFile = (string) (array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')))[0] ?? '');
$locations = locationsIn($listFile);
$selectedNames = selectedNamesIn($argv);
$sites = [];
$listed = [];

foreach ($locations as $file => $lines) {
    [$found, $skipped] = sitesIn($file, $lines, $selectedNames);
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
 * Fixes what TernaryWorkTest finds.
 *
 * The ternaries on the lines that can become a method: their name, variables and where they stand.
 *
 * @param  list<int>  $lines
 * @param  array<string, string>  $selectedNames
 * @return array{list<array<string, mixed>>, list<string>}
 */
function sitesIn(string $file, array $lines, array $selectedNames): array
{
    $code = (string) file_get_contents(ROOT.'/'.$file);
    $finder = new NodeFinder();
    $sites = [];
    $skipped = [];

    foreach ($finder->findInstanceOf(parsed($file, $code), Ternary::class) as $ternary) {
        if (! in_array($ternary->getStartLine(), $lines, true) || isInsideFlagged($ternary, $lines)) {
            continue;
        }

        $location = "{$file}:{$ternary->getStartLine()}";
        $name = $selectedNames[$location] ?? nameOf($ternary);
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
            $skipped[] = "{$location}\t{$reason}";

            continue;
        }

        $sites[] = [
            'file' => $file,
            'place' => $location,
            'ternary' => $ternary,
            'node' => $ternary,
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
        $documentation = [];

        foreach ($site['variables'] as $variable) {
            [$native, $documentation, $classes] = nativeTypeOf($siteTypes[$variable]);
            array_push($imports, ...$classes);
            $parameters[] = "{$native} \${$variable}";

            if ($documentation !== null) {
                $documentation[] = "@param  {$documentation}  \${$variable}";
            }
        }

        [$returnNative, $returnDocumentation, $returnClasses] = nativeTypeOf($siteTypes['']);
        array_push($imports, ...$returnClasses);

        if ($returnDocumentation !== null) {
            $documentation[] = "@return {$returnDocumentation}";
        }

        $call = ($site['isStatic'] ? 'self::' : '$this->').$site['name'].'('.implode(', ', array_map(fn (string $variable) => "\${$variable}", $site['variables'])).')';
        $edits[] = [
            $ternary->getStartFilePos(),
            $ternary->getEndFilePos() + 1,
            $call,
        ];
        $methods[] = methodText($site, $code, $parameters, $documentation, $returnNative);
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
 * @param  list<string>  $documentation
 */
function methodText(array $site, string $code, array $parameters, array $documentation, string $returnNative): string
{
    $ternary = $site['ternary'];
    // The plain branch returns early; where both branches work, they keep the order they were written in.
    $isIfPlain = ! holdsCallWithArguments($ternary->if) || holdsCallWithArguments($ternary->else);
    $plain = $isIfPlain ? $ternary->if : $ternary->else;
    $work = $isIfPlain ? $ternary->else : $ternary->if;
    $condition = $isIfPlain ? textOf($code, $ternary->cond) : negated($code, $ternary->cond);
    $documentation = $documentation === [] ? '' : "    /**\n".implode('', array_map(fn (string $line) => "     * {$line}\n", $documentation))."     */\n";
    $static = $site['isStatic'] ? 'static ' : '';

    return "\n{$documentation}    private {$static}function {$site['name']}(".implode(', ', $parameters)."): {$returnNative}\n    {\n"
        ."        if ({$condition}) {\n            return ".oneLevel(textOf($code, $plain)).";\n        }\n\n"
        .'        return '.oneLevel(textOf($code, $work)).";\n    }\n";
}

function holdsCallWithArguments(Expr $value): bool
{
    $found = new NodeFinder()->findFirst([$value], fn (Node $node) => $node instanceof Expr\CallLike
        && ! $node->isFirstClassCallable() && $node->getArgs() !== []);

    return $found !== null;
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
