<?php

declare(strict_types=1);

/**
 * One-off: rewrites static model calls to resolver expressions and deletes the model methods.
 * Usage: php rewrite-calls.php <mapping.json> [--apply]
 * Mapping: {"Model\\Class::method": {"resolver": "Resolver\\Class", "template": "XResolver::oneById(%args%)->resolve()", "delete": true}}
 */

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

require __DIR__.'/../../vendor/autoload.php';

$mapping = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
$apply = in_array('--apply', $argv, true);
$root = realpath(__DIR__.'/../..');
$finder = new NodeFinder();

function parsed(string $file): array
{
    $code = file_get_contents($file);
    $ast = new ParserFactory()->createForHostVersion()->parse($code);
    $t = new NodeTraverser();
    $t->addVisitor(new NameResolver(null, ['preserveOriginalNames' => true]));

    return [$code, $t->traverse($ast)];
}

$names = array_map(fn ($k) => substr($k, strpos($k, '::') + 2), array_keys($mapping));
$edits = [];
$imports = [];

foreach (['app', 'domain', 'tests', 'database', 'routes'] as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $file = $f->getPathname();
        if (! str_ends_with($file, '.php')) {
            continue;
        }
        $raw = file_get_contents($file);
        $hit = false;
        foreach ($names as $n) {
            if (str_contains($raw, $n)) {
                $hit = true;
            }
        }
        if (! $hit) {
            continue;
        }
        [$code, $ast] = parsed($file);
        $owner = $finder->findFirstInstanceOf($ast, Node\Stmt\ClassLike::class)?->namespacedName?->toString();
        foreach ($finder->findInstanceOf($ast, Node\Expr\StaticCall::class) as $call) {
            if (! $call->class instanceof Node\Name || ! $call->name instanceof Node\Identifier) {
                continue;
            }
            $class = in_array($call->class->toLowerString(), ['self', 'static'], true) ? $owner : $call->class->toString();
            $key = $class.'::'.$call->name->toString();
            if (! isset($mapping[$key])) {
                continue;
            }
            $entry = $mapping[$key];
            $modelClass = substr($key, 0, strpos($key, '::'));
            if ($owner === $modelClass && ($entry['delete'] ?? false)) {
                $method = null;
                foreach ($finder->findInstanceOf($ast, Node\Stmt\ClassMethod::class) as $m) {
                    if ($m->getStartFilePos() <= $call->getStartFilePos() && $m->getEndFilePos() >= $call->getEndFilePos()) {
                        $method = $m->name->toString();
                    }
                }
                if (isset($mapping[$modelClass.'::'.$method]) && ($mapping[$modelClass.'::'.$method]['delete'] ?? false)) {
                    continue;
                }
                echo "IN MODEL $file:{$call->getStartLine()} $key\n";
            }
            $args = substr($code, $call->args[0]?->getStartFilePos() ?? 0, $call->args === [] ? 0 : end($call->args)->getEndFilePos() - $call->args[0]->getStartFilePos() + 1);
            $text = str_replace('%args%', $args, $entry['template']);
            foreach ($call->args as $i => $arg) {
                $text = str_replace("%arg$i%", substr($code, $arg->getStartFilePos(), $arg->getEndFilePos() - $arg->getStartFilePos() + 1), $text);
            }
            $edits[$file][] = [$call->getStartFilePos(), $call->getEndFilePos() + 1, $text];
            if ($entry['resolver'] !== 'X') {
                $imports[$file][$entry['resolver']] = true;
            }
            echo "CALL $file:{$call->getStartLine()} $key\n";
        }
    }
}

// Delete the model methods.
foreach ($mapping as $key => $entry) {
    if (! ($entry['delete'] ?? false)) {
        continue;
    }
    [$modelClass, $method] = explode('::', $key);
    $file = new ReflectionClass($modelClass)->getFileName();
    $file = str_replace('/app/', $root.'/', $file);
    [$code, $ast] = parsed($file);
    foreach ($finder->findInstanceOf($ast, Node\Stmt\ClassMethod::class) as $m) {
        if ($m->name->toString() !== $method) {
            continue;
        }
        $start = $m->getDocComment()?->getStartFilePos() ?? $m->getStartFilePos();
        $lineStart = strrpos(substr($code, 0, $start), "\n") + 1;
        $end = $m->getEndFilePos() + 1;
        if (substr($code, $end, 2) === "\n\n") {
            $end++;
        }
        $edits[$file][] = [$lineStart, $end, ''];
        echo "DELETE $key\n";
    }
}

if (! $apply) {
    exit;
}

foreach ($edits as $file => $list) {
    $code = file_get_contents($file);
    usort($list, fn ($a, $b) => $b[0] <=> $a[0]);
    $lastStart = PHP_INT_MAX;
    foreach ($list as [$from, $to, $text]) {
        if ($to > $lastStart) {
            continue;
        }
        $code = substr($code, 0, $from).$text.substr($code, $to);
        $lastStart = $from;
    }
    foreach (array_keys($imports[$file] ?? []) as $class) {
        $short = substr($class, strrpos($class, '\\') + 1);
        if (preg_match('/^use [^;]*\\\\'.preg_quote($short).';/m', $code)) {
            continue;
        }
        if (preg_match('/^namespace ([^;]+);/m', $code, $ns) && $ns[1].'\\'.$short === $class) {
            continue;
        }
        $code = preg_replace('/^(namespace [^;]+;\n\n)/m', '$1use '.$class.";\n", $code, 1);
    }
    file_put_contents($file, $code);
}
