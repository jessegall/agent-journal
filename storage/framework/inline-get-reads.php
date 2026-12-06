<?php

declare(strict_types=1);

/**
 * One-off: rewrites inline find-by-id reads (X::query()/X::locked() with findOrFail, findOr, whereKey()->firstOrFail,
 * ->sole or ->firstOr) to the subject resolver's oneById or ofId makers. Usage: php inline-id-reads.php [--apply] files...
 */

use App\Support\Resolver\ModelResolver;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use PhpParser\ParserFactory;

require __DIR__.'/../../vendor/autoload.php';

$apply = in_array('--apply', $argv, true);
$files = array_values(array_filter(array_slice($argv, 1), fn ($a) => $a !== '--apply'));
$root = realpath(__DIR__.'/../..');

$resolvers = [];
$dirs = new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), fn ($f) => ! in_array($f->getFilename(), ['vendor', 'node_modules', '.git', 'storage', '.journal'], true));
foreach (new RecursiveIteratorIterator($dirs) as $f) {
    $path = $f->getPathname();
    if (! str_contains($path, '/Resolvers/') || ! str_ends_with($path, 'Resolver.php') || str_contains($path, '/vendor/') || str_contains($path, '/tests/')) {
        continue;
    }
    $code = file_get_contents($path);
    if (! str_contains($code, 'extends ModelResolver') || ! preg_match('/^namespace (.+);/m', $code, $ns)) {
        continue;
    }
    $class = $ns[1].'\\'.basename($path, '.php');
    if (class_exists($class) && is_subclass_of($class, ModelResolver::class)) {
        $resolvers[$class::modelClass()] = $class;
    }
}

$total = 0;
foreach ($files as $file) {
    $code = file_get_contents($file);
    $ast = new ParserFactory()->createForHostVersion()->parse($code);
    $t = new NodeTraverser();
    $t->addVisitor(new NameResolver(null, ['preserveOriginalNames' => true]));
    $t->addVisitor(new ParentConnectingVisitor());
    $ast = $t->traverse($ast);
    $edits = [];
    $imports = [];
    $text = fn (Node $n) => substr($code, $n->getStartFilePos(), $n->getEndFilePos() - $n->getStartFilePos() + 1);

    foreach (new NodeFinder()->findInstanceOf($ast, Node\Expr\StaticCall::class) as $start) {
        if (! $start->class instanceof Node\Name || ! $start->name instanceof Node\Identifier) {
            continue;
        }
        $how = $start->name->toString();
        $model = $start->class->toString();
        if (! in_array($how, ['query', 'locked'], true) || ! isset($resolvers[$model]) || $start->args !== []) {
            continue;
        }
        $chain = [];
        $node = $start;
        while (($p = $node->getAttribute('parent')) instanceof Node\Expr\MethodCall && $p->var === $node) {
            $chain[] = $p;
            $node = $p;
        }
        $getAt = array_search('get', array_map(fn ($m) => $m->name instanceof Node\Identifier ? $m->name->toString() : '?', $chain), true);
        if ($getAt === false || $getAt === 0 || $chain[$getAt]->args !== []) {
            continue;
        }
        $get = $chain[$getAt];
        $scopes = substr($code, $start->getEndFilePos() + 1, $get->var->getEndFilePos() - $start->getEndFilePos());
        $scopes = preg_replace('/\s*\n\s*/', '', $scopes);
        $short = substr($resolvers[$model], strrpos($resolvers[$model], '\\') + 1);
        $arrow = str_contains($scopes, '$this') ? 'fn' : 'static fn';
        $lock = $how === 'locked' ? '->locked()' : '';
        $new = "{$short}::withScope({$arrow} (JournalBuilder \$query) => \$query{$scopes}){$lock}->many()->resolve()";
        $lineStart = strrpos(substr($code, 0, $start->getStartFilePos()), "\n") + 1;
        $lineEnd = strpos($code, "\n", $get->getEndFilePos());
        $line = substr($code, $lineStart, $start->getStartFilePos() - $lineStart).$new.substr($code, $get->getEndFilePos() + 1, $lineEnd - $get->getEndFilePos() - 1);
        if (strlen($line) > 120 || str_contains($scopes, 'fn ') || str_contains($scopes, 'function')) {
            continue;
        }
        $node = $get;
        $edits[] = [$start->getStartFilePos(), $node->getEndFilePos() + 1, $new];
        $imports[$resolvers[$model]] = true;
        $imports['App\\Support\\Eloquent\\JournalBuilder'] = true;
    }

    if ($edits === []) {
        continue;
    }
    $total += count($edits);
    echo "$file ".count($edits)."\n";
    if (! $apply) {
        continue;
    }
    usort($edits, fn ($a, $b) => $b[0] <=> $a[0]);
    foreach ($edits as [$from, $to, $new]) {
        $code = substr($code, 0, $from).$new.substr($code, $to);
    }
    foreach (array_keys($imports) as $class) {
        $s = substr($class, strrpos($class, '\\') + 1);
        if (preg_match('/^use [^;]*\\\\'.$s.';/m', $code) || (preg_match('/^namespace ([^;]+);/m', $code, $ns) && $ns[1].'\\'.$s === $class)) {
            continue;
        }
        $code = preg_replace('/^(namespace [^;]+;\n\n)/m', '$1use '.$class.";\n", $code, 1);
    }
    file_put_contents($file, $code);
}
echo "total $total\n";
