<?php

declare(strict_types=1);

/**
 * One-off: moves model static reads onto their model's resolver as value makers and rewrites every caller.
 * Usage: php move-model-reads.php [--apply] <model files...>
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
$modelFiles = array_values(array_filter(array_slice($argv, 1), fn ($a) => $a !== '--apply'));
$root = realpath(__DIR__.'/../..');
$finder = new NodeFinder();

function parseFile(string $file): array
{
    $code = file_get_contents($file);
    $ast = new ParserFactory()->createForHostVersion()->parse($code);
    $t = new NodeTraverser();
    $t->addVisitor(new NameResolver(null, ['preserveOriginalNames' => true]));
    $t->addVisitor(new ParentConnectingVisitor());

    return [$code, $t->traverse($ast)];
}

function phpFiles(string $root): array
{
    $files = [];
    foreach (['app', 'domain', 'tests', 'database', 'routes', 'config'] as $dir) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (str_ends_with($f->getPathname(), '.php')) {
                $files[] = $f->getPathname();
            }
        }
    }

    return $files;
}

// Map model class => resolver class.
$resolvers = [];
foreach (phpFiles($root) as $file) {
    if (! str_contains($file, '/Resolvers/') || ! str_ends_with($file, 'Resolver.php') || str_contains($file, '/tests/')) {
        continue;
    }
    $code = file_get_contents($file);
    if (! str_contains($code, 'extends ModelResolver') || ! preg_match('/^namespace (.+);/m', $code, $ns)) {
        continue;
    }
    $class = $ns[1].'\\'.basename($file, '.php');
    if (class_exists($class) && is_subclass_of($class, ModelResolver::class)) {
        $resolvers[$class::modelClass()] = [$class, $file];
    }
}

// Collect the read methods to move.
$moves = [];
foreach ($modelFiles as $file) {
    [$code, $ast] = parseFile($file);
    $class = $finder->findFirstInstanceOf($ast, Node\Stmt\Class_::class);
    if ($class === null) {
        continue;
    }
    $model = $class->namespacedName->toString();
    if (! isset($resolvers[$model])) {
        echo "NO RESOLVER: $model\n";
        continue;
    }
    foreach ($class->getMethods() as $method) {
        if (! $method->isStatic() || ! $method->isPublic()) {
            continue;
        }
        $name = $method->name->toString();
        $body = substr($code, $method->getStartFilePos(), $method->getEndFilePos() - $method->getStartFilePos() + 1);
        if (! preg_match('/(self|static)::(query|locked)\(|'.preg_quote($class->name->toString()).'::(query|locked)\(/', $body)) {
            continue;
        }
        if (preg_match('/->(update|delete|save|insert\w*|increment|decrement|forceFill|forceDelete|upsert|firstOrCreate|updateOrCreate|create|saveAndAssert|raise|store\w*)\(|(self|static)::(create|record|open|start|file)\w*\(|\$this\b|new (self|static|'.preg_quote($class->name->toString()).')\b/', $body)) {
            continue;
        }
        $returnType = $method->returnType === null ? null : substr($code, $method->returnType->getStartFilePos(), $method->returnType->getEndFilePos() - $method->returnType->getStartFilePos() + 1);
        if ($returnType === null || in_array($returnType, ['void', 'never'], true)) {
            echo "SKIP return $returnType: $model::$name\n";
            continue;
        }
        $moves["$model::$name"] = compact('file', 'model', 'name', 'method', 'returnType') + ['resolver' => $resolvers[$model][0], 'resolverFile' => $resolvers[$model][1]];
    }
}

// Find every caller.
$callers = [];
$skip = [];
foreach (phpFiles($root) as $file) {
    $code = file_get_contents($file);
    $hit = false;
    foreach ($moves as $move) {
        if (str_contains($code, $move['name'])) {
            $hit = true;
            break;
        }
    }
    if (! $hit) {
        continue;
    }
    [$code, $ast] = parseFile($file);
    foreach ($finder->findInstanceOf($ast, Node\Expr\StaticCall::class) as $call) {
        if (! $call->class instanceof Node\Name || ! $call->name instanceof Node\Identifier) {
            continue;
        }
        $key = $call->class->toString().'::'.$call->name->toString();
        if (in_array($call->class->toLowerString(), ['self', 'static'], true)) {
            $owner = $finder->findFirstInstanceOf($ast, Node\Stmt\Class_::class)?->namespacedName?->toString();
            $key = $owner.'::'.$call->name->toString();
        }
        if (! isset($moves[$key])) {
            continue;
        }
        if (str_contains($file, '/Models/') || $call->isFirstClassCallable()) {
            $skip[$key] = "called from $file:{$call->getStartLine()}";
            continue;
        }
        $callers[$key][] = [$file, $call];
    }
}

foreach ($skip as $key => $why) {
    echo "SKIP $why: $key\n";
    unset($moves[$key]);
}

// Plan text edits per file.
$edits = [];
$imports = [];
$resolverAdditions = [];
$resolverImports = [];
$referenced = [];
$modelOf = [];
$removed = [];

foreach ($moves as $key => $move) {
    $method = $move['method'];
    [$modelCode] = [file_get_contents($move['file'])];
    $modelShort = substr($move['model'], strrpos($move['model'], '\\') + 1);
    $resolverShort = substr($move['resolver'], strrpos($move['resolver'], '\\') + 1);
    $maker = lcfirst(preg_replace('/^(find|resolve)(?=[A-Z])/', '', $move['name']));
    $resolverCode = file_get_contents($move['resolverFile']);
    if (preg_match('/function (scope)?'.preg_quote(ucfirst($maker)).'\(|function '.preg_quote($maker).'\(|\) '.preg_quote($maker).'\(/i', $resolverCode) || in_array($maker, ['all', 'of', 'for'], true)) {
        $maker = $move['name'];
    }
    $reader = 'read'.ucfirst($maker);

    // Doc comment.
    $doc = $method->getDocComment()?->getText() ?? "/**\n     */";
    $docLines = array_map('trim', explode("\n", $doc));
    $summary = [];
    $tags = [];
    foreach (array_slice($docLines, 1, -1) as $line) {
        $line = preg_replace('/^\*\s?/', '', $line);
        if (str_starts_with($line, '@') || ($tags !== [] && $line !== '' && ! str_starts_with($line, '@'))) {
            $tags[] = $line;
        } elseif ($tags === []) {
            $summary[] = $line;
        }
    }
    while ($summary !== [] && end($summary) === '') {
        array_pop($summary);
    }
    $returnDoc = null;
    $otherTags = [];
    foreach ($tags as $tag) {
        if (str_starts_with($tag, '@return')) {
            $returnDoc = trim(substr($tag, 7));
        } else {
            $otherTags[] = $tag;
        }
    }
    $returnDoc ??= $move['returnType'];
    $returnDoc = preg_replace('/\b(self|static)\b/', $modelShort, $returnDoc);
    $nativeReturn = preg_replace('/\b(self|static)\b/', $modelShort, $move['returnType']);
    $paramTags = array_values(array_filter($otherTags, fn ($t) => str_starts_with($t, '@param')));
    $restTags = array_values(array_filter($otherTags, fn ($t) => ! str_starts_with($t, '@param')));

    $params = array_map(fn ($p) => substr($modelCode, $p->getStartFilePos(), $p->getEndFilePos() - $p->getStartFilePos() + 1), $method->params);
    $params = array_map(fn ($p) => preg_replace('/\b(self|static)\b/', $modelShort, $p), $params);
    $args = array_map(fn ($p) => ($p->variadic ? '...' : '').'$'.$p->var->name, $method->params);
    $uses = array_map(fn ($p) => '$'.$p->var->name, $method->params);

    $bodyStart = $method->stmts === [] ? null : $method->stmts[0];
    $open = strpos($modelCode, '{', $method->returnType->getEndFilePos());
    $body = substr($modelCode, $open + 1, $method->getEndFilePos() - $open - 1);
    $queryCount = preg_match_all('/\b(self|static|'.preg_quote($modelShort).')::(query|locked)\(\)/', $body);
    $start = $queryCount > 1 ? '$query->clone()' : '$query';
    $body = preg_replace('/\b(self|static|'.preg_quote($modelShort).')::query\(\)/', $start, $body);
    $body = preg_replace('/\b(self|static|'.preg_quote($modelShort).')::locked\(\)/', $start.'->locked()', $body);
    $body = preg_replace('/\bstatic::/', $modelShort.'::', $body);
    $body = preg_replace('/(?<![\w$\\\\])self\b/', $modelShort, $body);
    preg_match_all('/\b'.preg_quote($modelShort).'::([A-Za-z_]\w*)\b(\()?/', $body, $refs, PREG_SET_ORDER);
    foreach ($refs as $ref) {
        $referenced[$move['file']][isset($ref[2]) ? 'static' : 'const'][$ref[1]] = $move['resolverFile'];
    }
    preg_match_all('/->([a-z]\w*)\(/', $body, $refs);
    foreach ($refs[1] as $ref) {
        $referenced[$move['file']]['instance'][$ref] = $move['resolverFile'];
    }
    $modelOf[$move['file']] = [$move['model'], $modelShort];
    $removed[$move['file']][] = [$method->getDocComment()?->getStartFilePos() ?? $method->getStartFilePos(), $method->getEndFilePos() + 1];

    $docOut = static function (array $summary, array $tags): string {
        $lines = ['    /**'];
        foreach ($summary as $l) {
            $lines[] = rtrim('     * '.$l);
        }
        if ($summary !== [] && $tags !== []) {
            $lines[] = '     *';
        }
        foreach ($tags as $l) {
            $lines[] = '     * '.$l;
        }
        $lines[] = '     */';

        return implode("\n", $lines);
    };

    $makerTags = [...$paramTags, '@return '.$resolverShort.'<'.$returnDoc.'>', ...$restTags];
    $readerTags = ['@param  JournalBuilder<'.$modelShort.'>  $query', ...$paramTags, '@return '.$returnDoc, ...$restTags];
    $readerTags = array_values(array_filter($readerTags, fn ($t) => ! str_starts_with($t, '@throws') || true));

    $argList = implode(', ', ['$query', ...$args]);
    $useList = $uses === [] ? '' : '';
    $text = "\n".$docOut($summary === [] ? ['The '.$modelShort.' answer named '.$maker.'.'] : $summary, $makerTags)."\n"
        .'    public static function '.$maker.'('.implode(', ', $params).'): self'."\n"
        ."    {\n"
        .'        return new self(static fn (JournalBuilder $query) => self::'.$reader.'('.$argList.'));'."\n"
        ."    }\n\n"
        .$docOut([], $readerTags)."\n"
        .'    private static function '.$reader.'('.implode(', ', ['JournalBuilder $query', ...$params]).'): '.$nativeReturn."\n"
        .'    {'.$body."}\n";
    $resolverAdditions[$move['resolverFile']][] = $text;

    // Imports the moved code needs: the model file's own, its namespace's classes, the model.
    [, $modelAst] = parseFile($move['file']);
    foreach ($finder->findInstanceOf($modelAst, Node\Stmt\Use_::class) as $use) {
        foreach ($use->uses as $u) {
            $resolverImports[$move['resolverFile']][$u->name->toString()] = $u->alias?->toString();
        }
    }
    $resolverImports[$move['resolverFile']][$move['model']] = null;
    $resolverImports[$move['resolverFile']]['App\\Support\\Eloquent\\JournalBuilder'] = null;
    $namespace = substr($move['model'], 0, strrpos($move['model'], '\\'));
    preg_match_all('/\b([A-Z][A-Za-z0-9]+)\b/', implode(' ', [$body, ...$params, $returnDoc, ...$paramTags, ...$restTags]), $words);
    foreach (array_unique($words[1]) as $word) {
        if (class_exists("$namespace\\$word") || interface_exists("$namespace\\$word") || enum_exists("$namespace\\$word")) {
            $resolverImports[$move['resolverFile']]["$namespace\\$word"] = null;
        }
    }

    // Remove from the model.
    $start = $method->getDocComment()?->getStartFilePos() ?? $method->getStartFilePos();
    foreach ($method->attrGroups as $g) {
        $start = min($start, $g->getStartFilePos());
    }
    $lineStart = strrpos(substr($modelCode, 0, $start), "\n") + 1;
    $end = $method->getEndFilePos() + 1;
    if (substr($modelCode, $end, 2) === "\n\n") {
        $end += 1;
    } elseif (substr($modelCode, $end, 1) === "\n") {
        $end += 0;
    }
    $edits[$move['file']][] = [$lineStart, $end, ''];

    // Rewrite callers.
    foreach ($callers[$key] ?? [] as [$file, $call]) {
        $callerCode = file_get_contents($file);
        $clash = preg_match('/^(final |abstract |readonly )*class '.preg_quote($resolverShort).'\b/m', $callerCode) || (preg_match('/^use ([^;]+)\\\\'.preg_quote($resolverShort).';/m', $callerCode, $u) && $u[1].'\\'.$resolverShort !== $move['resolver']);
        $edits[$file][] = [$call->class->getStartFilePos(), $call->name->getEndFilePos() + 1, ($clash ? '\\'.$move['resolver'] : $resolverShort).'::'.$maker];
        if ($clash) {
            $edits[$file][] = [$call->getEndFilePos() + 1, $call->getEndFilePos() + 1, '->resolve()'];
            continue;
        }
        $edits[$file][] = [$call->getEndFilePos() + 1, $call->getEndFilePos() + 1, '->resolve()'];
        $imports[$file][$move['resolver']] = true;
    }
    echo "MOVE $key -> $resolverShort::$maker (".count($callers[$key] ?? [])." callers)\n";
}

// Private model members the moved reads use: moved along when nothing else in the model uses them, else made public.
foreach ($referenced as $modelFile => $kinds) {
    [$modelClass, $modelShort] = $modelOf[$modelFile];
    $modelCode = file_get_contents($modelFile);
    $remaining = $modelCode;
    $spans = $removed[$modelFile];
    usort($spans, fn ($a, $b) => $b[0] <=> $a[0]);
    foreach ($spans as [$from, $to]) {
        $remaining = substr($remaining, 0, $from).substr($remaining, $to);
    }
    [, $modelAst] = parseFile($modelFile);
    $class = $finder->findFirstInstanceOf($modelAst, Node\Stmt\Class_::class);
    $reflection = new ReflectionClass($modelClass);
    foreach ($class->stmts as $stmt) {
        $isConst = $stmt instanceof Node\Stmt\ClassConst;
        $isMethod = $stmt instanceof Node\Stmt\ClassMethod;
        if ((! $isConst && ! $isMethod) || ! $stmt->isPrivate()) {
            continue;
        }
        $name = $isConst ? $stmt->consts[0]->name->toString() : $stmt->name->toString();
        $kind = $isConst ? 'const' : ($stmt->isStatic() ? 'static' : 'instance');
        $resolverFile = $kinds[$kind][$name] ?? null;
        if ($resolverFile === null) {
            continue;
        }
        $start = $stmt->getDocComment()?->getStartFilePos() ?? $stmt->getStartFilePos();
        $lineStart = strrpos(substr($modelCode, 0, $start), "\n") + 1;
        $stmtText = substr($modelCode, $lineStart, $stmt->getEndFilePos() + 1 - $lineStart);
        $declaration = preg_quote($stmtText, '/');
        $others = preg_replace('/'.$declaration.'/', '', $remaining, 1);
        $usedElsewhere = $isConst ? preg_match('/\b'.$name.'\b/', $others) : preg_match('/\b'.$name.'\(/', $others);
        if ($kind === 'instance' || $usedElsewhere) {
            $public = preg_replace('/\bprivate\b/', 'public', $stmtText, 1);
            $edits[$modelFile][] = [$lineStart, $stmt->getEndFilePos() + 1, $public];
            echo "PUBLIC $modelShort::$name\n";
            continue;
        }
        $end = $stmt->getEndFilePos() + 1;
        if (substr($modelCode, $end, 2) === "\n\n") {
            $end += 1;
        }
        $edits[$modelFile][] = [$lineStart, $end, ''];
        $moved = preg_replace('/\bstatic::/', $modelShort.'::', $stmtText);
        $moved = preg_replace('/(?<![\w$\\\\])self\b/', $modelShort, $moved);
        foreach ($resolverAdditions[$resolverFile] as $i => $text) {
            $resolverAdditions[$resolverFile][$i] = preg_replace('/\b'.preg_quote($modelShort).'::'.$name.'\b/', 'self::'.$name, $text);
        }
        $resolverAdditions[$resolverFile][] = "\n".$moved."\n";
        echo "MOVED MEMBER $modelShort::$name\n";
    }
}

if (! $apply) {
    exit;
}

foreach ($edits as $file => $list) {
    $code = file_get_contents($file);
    usort($list, fn ($a, $b) => $b[0] <=> $a[0] ?: $b[1] <=> $a[1]);
    foreach ($list as [$from, $to, $text]) {
        $code = substr($code, 0, $from).$text.substr($code, $to);
    }
    foreach (array_keys($imports[$file] ?? []) as $class) {
        $line = "use $class;";
        $short = substr($class, strrpos($class, '\\') + 1);
        if (str_contains($code, $line) || preg_match('/^use [^;]*\\\\'.preg_quote($short).';/m', $code)) {
            continue;
        }
        if (preg_match('/^namespace ([^;]+);/m', $code, $ns) && $ns[1].'\\'.$short === $class) {
            continue;
        }
        $code = preg_replace('/^(namespace [^;]+;\n\n)/m', '$1'.$line."\n", $code, 1);
    }
    file_put_contents($file, $code);
}

foreach ($resolverAdditions as $file => $texts) {
    $code = file_get_contents($file);
    $close = strrpos($code, '}');
    $before = rtrim(substr($code, 0, $close));
    $code = $before."\n".implode('', $texts)."}\n";
    $lines = [];
    preg_match_all('/^use ([^; ]+)(?: as (\w+))?;/m', $code, $existing, PREG_SET_ORDER);
    $shorts = [basename($file, '.php') => '(self)'];
    foreach ($existing as $e) {
        $shorts[$e[2] ?? substr($e[1], strrpos($e[1], '\\') + 1)] = $e[1];
    }
    foreach ($resolverImports[$file] as $class => $alias) {
        $short = $alias ?? substr($class, strrpos($class, '\\') + 1);
        if (($shorts[$short] ?? null) === $class) {
            continue;
        }
        if (isset($shorts[$short])) {
            $addedStart = strlen($before);
            $added = substr($code, $addedStart);
            $added = preg_replace('/(?<![\\\\\w$>:])'.preg_quote($short).'\b/', '\\'.$class, $added);
            $code = substr($code, 0, $addedStart).$added;
            continue;
        }
        $shorts[$short] = $class;
        $lines[] = 'use '.$class.($alias ? " as $alias" : '').';';
    }
    if ($lines !== []) {
        $code = preg_replace('/^(namespace [^;]+;\n\n)/m', '$1'.implode("\n", $lines)."\n", $code, 1);
    }
    file_put_contents($file, $code);
}

