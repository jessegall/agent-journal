<?php

declare(strict_types=1);

/*
 * Lists each call of a method by name whose arguments are to be put in another order, and with --apply rewrites them:
 * the arguments are taken from the syntax tree, so a nested call or a closure among them moves whole. --to gives the
 * call a new name in the same run.
 *
 *   php tools/refactoring/reorder-call-arguments.php --method=runAsJournal --order=1,0 [--to=asSystem] [--apply] <paths>
 */

require_once __DIR__.'/../../vendor/autoload.php';

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

$options = getopt('', ['method:', 'order:', 'to::', 'apply']);
$method = (string) ($options['method'] ?? '');
$order = array_map(intval(...), explode(',', (string) ($options['order'] ?? '')));
$newName = isset($options['to']) ? (string) $options['to'] : $method;
$isApplying = array_key_exists('apply', $options);
$paths = array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')));

if ($method === '' || $paths === []) {
    fwrite(STDERR, "Name a --method, an --order and the paths.\n");
    exit(1);
}

$parser = new ParserFactory()->createForNewestSupportedVersion();
$finder = new NodeFinder();
$calls = 0;

foreach (phpFilesUnder($paths) as $file) {
    $code = (string) file_get_contents($file);
    $tree = $parser->parse($code) ?? [];
    $matches = $finder->find($tree, fn (Node $node) => isCallOf($node, $method, count($order)));

    if ($matches === []) {
        continue;
    }

    $calls += count($matches);
    echo $file.' '.count($matches).PHP_EOL;

    if ($isApplying) {
        file_put_contents($file, rewritten($code, $matches, $order, $newName));
    }
}

echo "{$calls} calls ".($isApplying ? 'rewritten' : 'to rewrite; run again with --apply').PHP_EOL;

/**
 * Whether the node calls the method with exactly as many plain arguments as the order names.
 */
function isCallOf(Node $node, string $method, int $count): bool
{
    if (! $node instanceof MethodCall || ! $node->name instanceof Identifier || $node->name->toString() !== $method) {
        return false;
    }

    return ! $node->isFirstClassCallable() && count($node->getArgs()) === $count;
}

/**
 * The code with each call renamed and its arguments in the new order, the last call in the file first so the earlier
 * offsets stay right.
 *
 * @param  list<MethodCall>  $calls
 * @param  list<int>  $order
 */
function rewritten(string $code, array $calls, array $order, string $newName): string
{
    usort($calls, fn (MethodCall $a, MethodCall $b) => $b->getStartFilePos() <=> $a->getStartFilePos());

    foreach ($calls as $call) {
        $arguments = $call->getArgs();
        $texts = array_map(fn (Node $argument) => textOf($code, $argument), $arguments);

        // Each place takes the text of the argument the order puts there, the last place first, so the layout between
        // the arguments stays as it was.
        foreach (array_reverse(array_keys($arguments), true) as $place) {
            $start = $arguments[$place]->getStartFilePos();
            $end = $arguments[$place]->getEndFilePos();
            $code = substr($code, 0, $start).$texts[$order[$place]].substr($code, $end + 1);
        }

        $nameStart = $call->name->getStartFilePos();
        $nameEnd = $call->name->getEndFilePos();
        $code = substr($code, 0, $nameStart).$newName.substr($code, $nameEnd + 1);
    }

    return $code;
}

function textOf(string $code, Node $node): string
{
    return substr($code, $node->getStartFilePos(), $node->getEndFilePos() - $node->getStartFilePos() + 1);
}

/**
 * @param  list<string>  $paths
 * @return list<string>
 */
function phpFilesUnder(array $paths): array
{
    $files = [];

    foreach ($paths as $path) {
        if (is_file($path)) {
            $files[] = $path;

            continue;
        }

        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));

        foreach ($entries as $entry) {
            if ($entry->getExtension() === 'php') {
                $files[] = $entry->getPathname();
            }
        }
    }

    sort($files);

    return $files;
}
