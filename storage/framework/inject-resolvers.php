<?php

declare(strict_types=1);

/**
 * One-off: moves static subject-resolver calls in the given files onto #[Resolver] constructor parameters.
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
$attributeClass = 'App\\Support\\Resolver\\Attributes\\Resolver';

foreach ($files as $file) {
    $code = file_get_contents($file);
    $parser = new ParserFactory()->createForHostVersion();
    $ast = $parser->parse($code);
    $traverser = new NodeTraverser();
    $traverser->addVisitor(new NameResolver(null, ['preserveOriginalNames' => true]));
    $traverser->addVisitor(new ParentConnectingVisitor());
    $ast = $traverser->traverse($ast);
    $finder = new NodeFinder();
    $class = $finder->findFirstInstanceOf($ast, Node\Stmt\Class_::class);

    if ($class === null) {
        echo "SKIP no class: $file\n";
        continue;
    }

    $calls = [];
    $blocked = null;

    foreach ($finder->findInstanceOf($class, Node\Expr\StaticCall::class) as $call) {
        if (! $call->class instanceof Node\Name || ! $call->name instanceof Node\Identifier) {
            continue;
        }
        $fqn = $call->class->toString();
        if (! class_exists($fqn) || ! is_subclass_of($fqn, ModelResolver::class)) {
            continue;
        }
        for ($up = $call->getAttribute('parent'); $up !== null; $up = $up->getAttribute('parent')) {
            if (($up instanceof Node\Expr\Closure || $up instanceof Node\Expr\ArrowFunction) && $up->static) {
                $blocked = "static closure at line {$call->getStartLine()}";
            }
            if ($up instanceof Node\Stmt\ClassMethod && $up->isStatic()) {
                $blocked = "static method at line {$call->getStartLine()}";
            }
            if ($up instanceof Node\Stmt\ClassMethod && $up->name->toString() === '__construct') {
                $blocked = "constructor at line {$call->getStartLine()}";
            }
        }
        $calls[$fqn][] = $call;
    }

    if ($calls === []) {
        continue;
    }

    if ($blocked !== null) {
        echo "SKIP $blocked: $file\n";
        continue;
    }

    $edits = [];
    $params = [];
    $constructor = $class->getMethod('__construct');
    $existingText = $constructor === null ? '' : substr($code, $constructor->getStartFilePos(), $constructor->getEndFilePos() - $constructor->getStartFilePos() + 1);

    foreach ($calls as $fqn => $list) {
        $short = substr($fqn, strrpos($fqn, '\\') + 1);
        $property = lcfirst($short);
        $reflection = new ReflectionClass($fqn);
        $lockAll = true;
        $alreadyInjected = str_contains($existingText, '$'.$property);

        foreach ($list as $call) {
            $maker = $call->name->toString();
            $declared = $reflection->hasMethod($maker) && $reflection->getMethod($maker)->isPublic();
            $parent = $call->getAttribute('parent');
            $locked = $parent instanceof Node\Expr\MethodCall && $parent->var === $call
                && $parent->name instanceof Node\Identifier && $parent->name->toString() === 'locked';
            $lockAll = $lockAll && ! $declared && $locked && ! $alreadyInjected;
        }

        foreach ($list as $call) {
            $nameEnd = $call->name->getStartFilePos();
            $edits[] = [$call->class->getStartFilePos(), $nameEnd, '$this->'.$property.'->'];
            if ($lockAll) {
                $parent = $call->getAttribute('parent');
                $edits[] = [$call->getEndFilePos() + 1, $parent->getEndFilePos() + 1, ''];
            }
        }

        if ($alreadyInjected) {
            continue;
        }

        $attribute = $lockAll ? '#[Resolver(lock: true)]' : '#[Resolver]';
        $params[] = "$attribute private $short \$$property";
    }

    $readonly = $class->isReadonly();
    $params = array_map(fn ($p) => $readonly ? $p : str_replace('private ', 'private readonly ', $p), $params);

    if ($params !== [] && $constructor !== null) {
        $existing = array_map(fn ($p) => trim(substr($code, $p->getStartFilePos(), $p->getEndFilePos() - $p->getStartFilePos() + 1)), $constructor->params);
        $all = [...$existing, ...$params];
        $open = strpos($code, '(', $constructor->name->getEndFilePos());
        $close = $constructor->params === [] ? strpos($code, ')', $open) : strpos($code, ')', end($constructor->params)->getEndFilePos());
        $edits[] = [$open + 1, $close, parameterList($all, 'public function __construct(')];
    } elseif ($params !== []) {
        $firstMethod = $class->getMethods()[0];
        $start = $firstMethod->getDocComment()?->getStartFilePos() ?? $firstMethod->getStartFilePos();
        foreach ($firstMethod->attrGroups as $group) {
            $start = min($start, $group->getStartFilePos());
        }
        $lineStart = strrpos(substr($code, 0, $start), "\n") + 1;
        $text = '    public function __construct('.parameterList(array_values($params), 'public function __construct(').") {}\n\n";
        $edits[] = [$lineStart, $lineStart, $text];
    }

    if (! str_contains($code, "use $attributeClass;")) {
        $uses = $finder->findInstanceOf($ast, Node\Stmt\Use_::class);
        $lastUse = end($uses);
        $edits[] = [$lastUse->getEndFilePos() + 1, $lastUse->getEndFilePos() + 1, "\nuse $attributeClass;"];
    }

    usort($edits, fn ($a, $b) => $b[0] <=> $a[0]);
    foreach ($edits as [$from, $to, $text]) {
        $code = substr($code, 0, $from).$text.substr($code, $to);
    }

    echo "CHANGED: $file\n";
    if ($apply) {
        file_put_contents($file, $code);
    }
}

/**
 * @param  list<string>  $all
 */
function parameterList(array $all, string $prefix): string
{
    $single = implode(', ', $all);
    if (strlen('    '.$prefix.$single.') {}') <= 120) {
        return $single;
    }

    return "\n        ".implode(",\n        ", $all).",\n    ";
}
