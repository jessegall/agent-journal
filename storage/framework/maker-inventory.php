<?php

// Lists every maker of every resolver with the query it runs, and flags makers whose query repeats another's.
require __DIR__.'/../../vendor/autoload.php';

use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;

$parser = (new ParserFactory())->createForNewestSupportedVersion();
$printer = new Standard();
$files = array_merge(glob('app/Resolvers/*/*Resolver.php'), glob('domain/*/src/Resolvers/*Resolver.php'));
$out = [];
$dupes = [];
$total = 0;
foreach ($files as $file) {
    $class = basename($file, '.php');
    $methods = (new NodeFinder())->findInstanceOf($parser->parse(file_get_contents($file)), ClassMethod::class);
    $byName = [];
    foreach ($methods as $m) { $byName[$m->name->toString()] = $m; }
    $rows = [];
    $seen = [];
    foreach ($methods as $m) {
        $name = $m->name->toString();
        $isScope = $m->isStatic() && str_starts_with($name, 'scope');
        $isValue = $m->isStatic() && $m->isPublic() && ! in_array($name, ['modelClass'], true) && ! str_starts_with($name, 'scope');
        if (! $isScope && ! $isValue) { continue; }
        $maker = $isScope ? lcfirst(substr($name, 5)) : $name;
        $params = implode(', ', array_map(fn ($p) => $printer->prettyPrint([$p]), $m->params));
        $body = $printer->prettyPrint($m->stmts ?? []);
        $read = 'read'.ucfirst($maker);
        if (isset($byName[$read])) { $body .= "\n    read: ".$printer->prettyPrint($byName[$read]->stmts ?? []); }
        $body = preg_replace('/\s+/', ' ', $body);
        $norm = preg_replace('/\$\w+/', '$v', $body);
        $flag = '';
        if (preg_match('/whereKey\(\$v\)\)(?: ->refusing\([^)]*\)\)?)?;$/', $norm) || preg_match('/return \$query->whereKey\(\$v\)->(firstOrFail|first|sole)\(\);/', $norm)) { $flag .= ' [SAME AS oneById/optionalById]'; }
        if (isset($seen[$norm])) { $flag .= " [SAME QUERY AS {$seen[$norm]}]"; $dupes[] = "{$class}::{$maker} = {$class}::{$seen[$norm]}"; }
        $seen[$norm] ??= $maker;
        $kind = $isScope ? 'scope' : 'value';
        $rows[] = "- {$maker}({$params}) [{$kind}]{$flag}\n    ".mb_strimwidth($body, 0, 400, '…');
        $total++;
    }
    if ($rows !== []) { $out[] = "## {$class} ({$file})\n".implode("\n", $rows)."\n"; }
}
file_put_contents($argv[1], "# Resolver makers: {$total}\n\n## Same query within one resolver\n".implode("\n", $dupes)."\n\n".implode("\n", $out));
echo "{$total} makers, ".count($dupes)." same-query pairs\n";
