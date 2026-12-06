<?php
// One-off: moves class constants declared after a method up to just below the class's trait uses.
require __DIR__.'/../../vendor/autoload.php';
use PhpParser\Node;
use PhpParser\ParserFactory;
foreach (array_slice($argv, 1) as $file) {
    $code = file_get_contents($file);
    $ast = new ParserFactory()->createForHostVersion()->parse($code);
    $class = new PhpParser\NodeFinder()->findFirstInstanceOf($ast, Node\Stmt\Class_::class);
    if ($class === null) continue;
    $seenMethod = false; $lift = []; $anchor = null;
    foreach ($class->stmts as $stmt) {
        if ($stmt instanceof Node\Stmt\TraitUse || ($stmt instanceof Node\Stmt\ClassConst && ! $seenMethod)) { $anchor = $stmt->getEndFilePos() + 1; }
        if ($stmt instanceof Node\Stmt\ClassMethod) { $seenMethod = true; }
        if ($stmt instanceof Node\Stmt\ClassConst && $seenMethod) { $lift[] = $stmt; }
    }
    if ($lift === [] || $anchor === null) continue;
    $texts = []; $cuts = [];
    foreach ($lift as $stmt) {
        $start = $stmt->getDocComment()?->getStartFilePos() ?? $stmt->getStartFilePos();
        $lineStart = strrpos(substr($code, 0, $start), "\n") + 1;
        $end = $stmt->getEndFilePos() + 1;
        if (substr($code, $end, 2) === "\n\n") { $end++; }
        $texts[] = rtrim(substr($code, $lineStart, $stmt->getEndFilePos() + 1 - $lineStart));
        $cuts[] = [$lineStart, $end];
    }
    usort($cuts, fn ($a, $b) => $b[0] <=> $a[0]);
    foreach ($cuts as [$a, $b]) { $code = substr($code, 0, $a).substr($code, $b); }
    $code = substr($code, 0, $anchor)."\n\n".implode("\n\n", $texts).substr($code, $anchor);
    file_put_contents($file, $code);
    echo "LIFTED $file\n";
}
