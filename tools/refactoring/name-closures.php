<?php

declare(strict_types=1);

/*
 * Moves what the nested closure check finds into a private method named by hand: a closure that holds another closure
 * becomes the method, and a loop given a closure as one side of a condition becomes a method that answers it.
 * PHPStan dumps the types; --show lists the places, --apply writes, and --names=<file> gives "<file>:<line> <name>".
 */

require_once __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/method-extraction.php';

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\NodeFinder;

$isApplying = in_array('--apply', $argv, true);
$listFile = (string) (array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')))[0] ?? '');
$selectedNames = selectedNamesIn($argv);

// --show prints each place with the method it sits in and its text, to choose the names from.
if (in_array('--show', $argv, true)) {
    foreach (locationsIn($listFile) as $file => $lines) {
        $code = (string) file_get_contents(ROOT.'/'.$file);
        $statements = parsed($file, $code);

        foreach ($lines as $line) {
            $node = outerClosureAt($statements, $line) ?? loopAt($statements, $line);
            $text = $node === null ? '?' : (string) preg_replace('/\s+/', ' ', textOf($code, $node));
            echo "{$file}:{$line}\t", $node === null ? '-' : enclosingMethodOf($node)?->name->toString(), "\t", substr($text, 0, 170), "\n";
        }
    }

    exit(0);
}

$sites = [];
$listed = [];

foreach (locationsIn($listFile) as $file => $lines) {
    [$found, $skipped] = closureSitesIn($file, $lines, $selectedNames);
    array_push($sites, ...$found);
    array_push($listed, ...$skipped);
}

[$sites, $nested] = withoutNested($sites);
array_push($listed, ...$nested);
$types = dumpedTypesOf($sites);
$written = 0;

foreach (array_unique(array_column($sites, 'file')) as $file) {
    $fileSites = array_values(array_filter($sites, fn (array $site) => $site['file'] === $file));
    [$code, $skipped] = closuresRewritten($file, $fileSites, $types);
    array_push($listed, ...$skipped);

    if ($code !== null && $isApplying) {
        file_put_contents(ROOT.'/'.$file, $code);
        $written++;
    }
}

foreach ($listed as $line) {
    echo $line, "\n";
}

echo count($sites), ' places found, written in ', $written, $isApplying ? ' files' : ' files (dry run)', '; ', count($listed), " listed to fix by hand\n";

/**
 * Fixes what NestedClosuresTest finds.
 *
 * The sites with those inside another site of the same file left for the next round, as the outer one moves first.
 *
 * @param  list<array<string, mixed>>  $sites
 * @return array{list<array<string, mixed>>, list<string>}
 */
function withoutNested(array $sites): array
{
    $kept = [];
    $nested = [];

    foreach ($sites as $site) {
        $isInside = array_any($sites, fn (array $other) => $other !== $site && $other['file'] === $site['file']
            && $other['node']->getStartFilePos() <= $site['node']->getStartFilePos()
            && $other['node']->getEndFilePos() >= $site['node']->getEndFilePos());

        if ($isInside) {
            $nested[] = "{$site['place']}\tinside another place: run again after it moved";

            continue;
        }

        $kept[] = $site;
    }

    return [
        $kept,
        $nested,
    ];
}

/**
 * The places to move: on each line, the outer closure that holds another, or the loop that is one side of a condition.
 *
 * @param  list<int>  $lines
 * @param  array<string, string>  $selectedNames
 * @return array{list<array<string, mixed>>, list<string>}
 */
function closureSitesIn(string $file, array $lines, array $selectedNames): array
{
    $code = (string) file_get_contents(ROOT.'/'.$file);
    $statements = parsed($file, $code);
    $finder = new NodeFinder();
    $sites = [];
    $skipped = [];

    foreach ($lines as $line) {
        $location = "{$file}:{$line}";
        $node = outerClosureAt($statements, $line) ?? loopAt($statements, $line);
        $name = $selectedNames[$location] ?? null;
        $class = $node === null ? null : classOf($node);
        $statement = $node === null ? null : statementOf($node);

        $reason = match (true) {
            $node === null => 'no closure or loop starts here: move it by hand',
            $name === null => 'no name given',
            $class === null || enclosingMethodOf($node) === null => 'not in a class method',
            $statement === null => 'inside an arrow function: move the outer one first',
            $class->getMethod($name) !== null || isInherited($class, $name) => "a method {$name} already exists",
            isByReference($node) => 'it takes a variable by reference: move it by hand',
            default => null,
        };

        if ($reason !== null) {
            $skipped[] = "{$location}\t{$reason}";

            continue;
        }

        $parameters = $node instanceof Closure || $node instanceof ArrowFunction ? $node->params : [];
        $captured = capturedBy($node);

        $sites[] = [
            'file' => $file,
            'place' => $location,
            'node' => $node,
            'name' => $name,
            'variables' => $captured,
            'parameters' => $parameters,
            'statement' => $statement,
            'isStatic' => enclosingMethodOf($node)->isStatic() || isInStaticClosure($node)
                || (($node instanceof Closure || $node instanceof ArrowFunction) && $node->static),
            'code' => $code,
        ];
    }

    return [
        $sites,
        $skipped,
    ];
}

/**
 * The outermost closure starting on the line that holds another closure.
 *
 * @param  array<Node>  $statements
 */
function outerClosureAt(array $statements, int $line): Closure|ArrowFunction|null
{
    $finder = new NodeFinder();
    $closures = $finder->find($statements, fn (Node $node) => ($node instanceof Closure || $node instanceof ArrowFunction)
        && $node->getStartLine() === $line);

    foreach ($closures as $closure) {
        $body = $closure instanceof ArrowFunction ? [$closure->expr] : $closure->stmts;
        $holds = $finder->findFirst($body, fn (Node $node) => $node instanceof Closure || $node instanceof ArrowFunction);

        if ($holds !== null) {
            return $closure;
        }
    }

    return null;
}

/**
 * The call given a closure that starts on the line as one side of an && or ||.
 *
 * @param  array<Node>  $statements
 */
function loopAt(array $statements, int $line): Expr\CallLike|null
{
    foreach (new NodeFinder()->findInstanceOf($statements, Expr\BinaryOp::class) as $condition) {
        $isCondition = $condition instanceof Expr\BinaryOp\BooleanAnd || $condition instanceof Expr\BinaryOp\BooleanOr;

        foreach ($isCondition ? [
            $condition->left,
            $condition->right,
        ] : [] as $side) {
            $side = $side instanceof Expr\BooleanNot ? $side->expr : $side;
            $takesClosure = $side instanceof Expr\CallLike && ! $side->isFirstClassCallable()
                && array_any($side->getArgs(), fn (Node\Arg $argument) => $argument->value instanceof Closure
                    || $argument->value instanceof ArrowFunction);

            if ($takesClosure && $side->getStartLine() === $line) {
                return $side;
            }
        }
    }

    return null;
}

/**
 * The variables the node takes from around it: a closure's use list, or what an arrow function or a loop reads that
 * it neither declares as a parameter nor assigns itself.
 *
 * @return list<string>
 */
function capturedBy(Node $node): array
{
    if ($node instanceof Closure) {
        return array_map(fn (Expr\ClosureUse $use) => (string) $use->var->name, $node->uses);
    }

    $parameters = $node instanceof ArrowFunction ? $node->params : [];
    $parameterNames = array_map(fn (Node\Param $parameter) => $parameter->var instanceof Expr\Variable ? (string) $parameter->var->name : '', $parameters);
    $assigned = [];

    foreach (new NodeFinder()->findInstanceOf([$node], Expr\Assign::class) as $assign) {
        foreach (new NodeFinder()->findInstanceOf([$assign->var], Expr\Variable::class) as $variable) {
            $assigned[] = (string) $variable->name;
        }
    }

    return array_values(array_diff(variablesIn($node), $parameterNames, $assigned));
}

function isByReference(Node $node): bool
{
    $uses = $node instanceof Closure ? $node->uses : [];

    return array_any($uses, fn (Expr\ClosureUse $use) => $use->byRef);
}

/**
 * The file with each place replaced by a call of its new method, and the methods added at the end of the class.
 *
 * @param  list<array<string, mixed>>  $sites
 * @param  array<string, array<string, string>>  $types
 * @return array{string|null, list<string>}
 */
function closuresRewritten(string $file, array $sites, array $types): array
{
    $code = (string) file_get_contents(ROOT.'/'.$file);
    $edits = [];
    $methods = [];
    $imports = [];
    $skipped = [];

    foreach ($sites as $site) {
        $siteTypes = $types[$site['place']] ?? [];
        $missing = array_values(array_filter([
            ...$site['variables'],
            '',
        ], fn (string $variable) => ! isset($siteTypes[$variable])));
        $node = $site['node'];
        $isClosure = $node instanceof Closure || $node instanceof ArrowFunction;
        $untyped = array_filter($site['parameters'], fn (Node\Param $parameter) => $parameter->type === null);

        if ($missing !== [] || $untyped !== []) {
            $skipped[] = $site['place']."\ttyped: ".($untyped !== [] ? 'a parameter of the closure has no type' : 'PHPStan gave no type');

            continue;
        }

        $parameters = array_map(fn (Node\Param $parameter) => textOf($code, $parameter), $site['parameters']);
        $documentation = $isClosure ? parameterDocsOf($site['parameters'], $siteTypes[''], enclosingBuilderDoc($node)) : [];

        foreach ($site['variables'] as $variable) {
            [$native, $documentation, $classes] = nativeTypeOf($siteTypes[$variable]);
            array_push($imports, ...$classes);
            $parameters[] = "{$native} \${$variable}";

            if ($documentation !== null) {
                $documentation[] = "@param  {$documentation}  \${$variable}";
            }
        }

        $returnDescription = $isClosure ? closureReturnOf($siteTypes['']) : $siteTypes[''];
        [$returnNative, $returnDocumentation, $returnClasses] = $node instanceof Closure || $node instanceof ArrowFunction
            ? declaredOr($code, $node, $returnDescription)
            : nativeTypeOf($returnDescription);
        array_push($imports, ...$returnClasses);

        $builderDocumentation = enclosingBuilderDoc($node);

        if ($returnDocumentation === null && $returnNative === 'Builder' && $builderDocumentation !== null) {
            $returnDocumentation = $builderDocumentation;
        }

        if ($returnDocumentation !== null) {
            $documentation[] = "@return {$returnDocumentation}";
        }

        $call = callText($site, $isClosure);
        $edits[] = [
            $node->getStartFilePos(),
            $node->getEndFilePos() + 1,
            $call,
        ];
        $methods[] = closureMethodText($site, $code, $parameters, $documentation, $returnNative);
    }

    if ($edits === []) {
        return [
            null,
            $skipped,
        ];
    }

    $class = classOf($sites[0]['node']);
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
 * A doc line for each closure parameter whose type PHPStan knows more precisely than the declaration says, such as
 * Builder<Task> for a parameter declared Builder.
 *
 * @param  list<Node\Param>  $parameters
 * @param  string|null  $builderDocumentation  the query builder type the enclosing method documents, such as Builder<self>
 * @return list<string>
 */
function parameterDocsOf(array $parameters, string $described, string|null $builderDocumentation): array
{
    $open = strpos($described, '(');
    $returnAt = strlen($described) - strlen(closureReturnOf($described));
    $list = $open === false ? '' : substr($described, $open + 1, max(0, (int) strrpos(substr($described, 0, $returnAt), ')') - $open - 1));
    $types = $list === '' ? [] : array_map(fn (string $piece) => trim((string) preg_replace('/\s+\$\w+$/', '', $piece)), splitTopLevel($list));
    $documentation = [];

    foreach ($parameters as $index => $parameter) {
        $type = $types[$index] ?? '';

        $declared = $parameter->type instanceof Node\Name ? $parameter->type->getLast() : '';

        if (str_contains($type, '<') || str_contains($type, '{')) {
            $documentation[] = '@param  '.docOf($type).'  $'.$parameter->var->name;
        } elseif ($declared === 'Builder' && $builderDocumentation !== null) {
            $documentation[] = "@param  {$builderDocumentation}  \$".$parameter->var->name;
        }
    }

    return $documentation;
}

/**
 * The query builder type the enclosing method documents for its builder, such as Builder<self>, which a closure on
 * that query receives.
 */
function enclosingBuilderDoc(Node $node): string|null
{
    $documentation = enclosingMethodOf($node)?->getDocComment()?->getText() ?? '';

    if (preg_match('/@param\s+(Builder<[^>]+>)\s+\$/', $documentation, $match) === 1) {
        return $match[1];
    }

    return null;
}

/**
 * The parts of a list split at its top-level commas.
 *
 * @return list<string>
 */
function splitTopLevel(string $list): array
{
    $pieces = [];
    $depth = 0;
    $current = '';

    foreach (str_split($list) as $character) {
        $depth += match ($character) {
            '<', '{', '(' => 1,
            '>', '}', ')' => -1,
            default => 0,
        };

        if ($character === ',' && $depth === 0) {
            $pieces[] = $current;
            $current = '';

            continue;
        }

        $current .= $character;
    }

    return [
        ...$pieces,
        $current,
    ];
}

/**
 * The return type a closure declares, or the one PHPStan gives it.
 *
 * @return array{string, string|null, list<string>}
 */
function declaredOr(string $code, Closure|ArrowFunction $closure, string $described): array
{
    if ($closure->returnType !== null) {
        return [
            textOf($code, $closure->returnType),
            null,
            [],
        ];
    }

    return nativeTypeOf($described);
}

/**
 * The return type in PHPStan's description of a closure, such as bool in Closure(App\Access\HostAccess): bool.
 */
function closureReturnOf(string $described): string
{
    $depth = 0;

    foreach (str_split($described) as $position => $character) {
        $depth += match ($character) {
            '(', '<', '{' => 1,
            ')', '>', '}' => -1,
            default => 0,
        };

        if ($character === ')' && $depth === 0) {
            return trim(ltrim(substr($described, $position + 1), ': '));
        }
    }

    return 'mixed';
}

/**
 * What takes the place's place: a first-class callable when the closure reads nothing around it, a short arrow that
 * hands the method what it reads otherwise, and the method's answer for a loop.
 *
 * @param  array<string, mixed>  $site
 */
function callText(array $site, bool $isClosure): string
{
    $receiver = $site['isStatic'] ? 'self::' : '$this->';
    $parameterNames = array_map(fn (Node\Param $parameter) => '$'.$parameter->var->name, $site['parameters']);
    $arguments = implode(', ', [
        ...$parameterNames,
        ...array_map(fn (string $variable) => "\${$variable}", $site['variables']),
    ]);

    if (! $isClosure) {
        return "{$receiver}{$site['name']}({$arguments})";
    }

    if ($site['variables'] === []) {
        return "{$receiver}{$site['name']}(...)";
    }

    $static = $site['isStatic'] ? 'static ' : '';
    $parameters = implode(', ', array_map(fn (Node\Param $parameter) => textOf($site['code'], $parameter), $site['parameters']));

    return "{$static}fn ({$parameters}) => {$receiver}{$site['name']}({$arguments})";
}

/**
 * The private method: a closure's body as its own, or the loop as its answer.
 *
 * @param  array<string, mixed>  $site
 * @param  list<string>  $parameters
 * @param  list<string>  $documentation
 */
function closureMethodText(array $site, string $code, array $parameters, array $documentation, string $returnNative): string
{
    $node = $site['node'];
    $documentation = $documentation === [] ? '' : "    /**\n".implode('', array_map(fn (string $line) => "     * {$line}\n", $documentation))."     */\n";
    $static = $site['isStatic'] ? 'static ' : '';
    $isVoid = in_array($returnNative, ['void', 'never'], true);

    $body = match (true) {
        $node instanceof Closure => bodyOf($code, $node),
        $isVoid => '        '.oneLevel(textOf($code, $node instanceof ArrowFunction ? $node->expr : $node)).";\n",
        default => '        return '.oneLevel(textOf($code, $node instanceof ArrowFunction ? $node->expr : $node)).";\n",
    };

    return "\n{$documentation}    private {$static}function {$site['name']}(".implode(', ', $parameters)."): {$returnNative}\n    {\n{$body}    }\n";
}

/**
 * A closure's statements, indented as a method's body.
 */
function bodyOf(string $code, Closure $closure): string
{
    if ($closure->stmts === []) {
        return '';
    }

    $start = $closure->stmts[0]->getStartFilePos();
    $lineStart = (int) strrpos(substr($code, 0, $start), "\n") + 1;
    $text = substr($code, $lineStart, end($closure->stmts)->getEndFilePos() + 1 - $lineStart);
    $lines = explode("\n", $text);
    $indents = array_map(fn (string $line) => strlen($line) - strlen(ltrim($line)), array_filter($lines, fn (string $line) => trim($line) !== ''));
    $least = $indents === [] ? 0 : min($indents);

    return implode("\n", array_map(fn (string $line) => trim($line) === '' ? '' : '        '.substr($line, $least), $lines))."\n";
}
