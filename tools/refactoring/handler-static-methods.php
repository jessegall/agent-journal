<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\HandlerStaticMethodScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/**
 * Makes each static method HandlerStaticMethodsTest finds an instance method: drops its static, rewrites the
 * self:: and static:: calls to it in the classes and traits a handler is made of to $this->, and drops static from a
 * closure that then reaches $this. A call from any other class is left for a hand fix.
 *
 *   php tools/refactoring/handler-static-methods.php app domain
 *   php tools/refactoring/handler-static-methods.php --apply app domain
 */
final class HandlerStaticMethodRewriter extends RefactoringTool
{
    /**
     * The methods to make instance methods, by the class or trait that declares them.
     *
     * @var array<string, list<string>>
     */
    private array $methodsByType = [];

    /**
     * Every class and trait, with the classes and traits it is made of.
     *
     * @var array<string, list<string>>
     */
    private array $composingTypes = [];

    public function __construct()
    {
        $folders = [
            app_path(),
            ...DomainFileReader::domainCode(),
        ];
        $facts = [];

        foreach (ScanCache::findingsInFolders(new HandlerStaticMethodScan(), $folders) as $fileFacts) {
            array_push($facts, ...$fileFacts);
        }

        foreach (HandlerStaticMethodScan::findingsAmong($facts) as $finding) {
            [$type, $method] = explode('::', $finding);
            $this->methodsByType[$type][] = $method;
        }

        $this->composingTypes = self::composingTypesOf($facts);
    }

    protected function editsOf(ParsedFile $file): array
    {
        $edits = [];
        /** @var list<Stmt\Class_|Stmt\Trait_> $types */
        $types = new NodeFinder()->find($file->statements, static fn (Node $node) => $node instanceof Stmt\Class_ || $node instanceof Stmt\Trait_);

        foreach ($types as $type) {
            $name = $type->namespacedName?->toString() ?? '';

            $this->leaveOutsideCalls($file, $type);
            array_push($edits, ...$this->declarationEdits($file, $type, $name));
            array_push($edits, ...$this->callEdits($file, $type, $this->methodsReachedFrom($name)));
        }

        return $edits;
    }

    /**
     * @param  list<string>  $facts
     * @return array<string, list<string>>
     */
    private static function composingTypesOf(array $facts): array
    {
        $parents = [];
        $traits = [];
        $handlers = [];

        foreach ($facts as $fact) {
            $words = explode(' ', $fact);

            if ($words[0] === 'extends') {
                $parents[$words[1]] = $words[2];
            }

            if ($words[0] === 'uses') {
                $traits[$words[1]][] = $words[2];
            }

            if ($words[0] === 'handler') {
                $handlers[$words[1]] = true;
            }
        }

        $types = array_unique([...array_keys($parents), ...array_keys($traits), ...array_keys($handlers)]);
        $words = [];

        foreach ($types as $type) {
            $words[$type] = self::madeOf($type, $parents, $traits);
        }

        return $words;
    }

    /**
     * The type, the classes it extends and every trait any of them uses, through traits that use traits.
     *
     * @param  array<string, string>  $parents
     * @param  array<string, list<string>>  $traits
     * @return list<string>
     */
    private static function madeOf(string $type, array $parents, array $traits): array
    {
        $found = [];
        $pending = [$type];

        while ($pending !== []) {
            $current = array_pop($pending);

            if (isset($found[$current])) {
                continue;
            }

            $found[$current] = true;
            array_push($pending, ...($traits[$current] ?? []));

            if (isset($parents[$current])) {
                $pending[] = $parents[$current];
            }
        }

        return array_keys($found);
    }

    /**
     * Every method to rewrite that the type reaches: its own, its base classes' and its traits'.
     *
     * @return list<string>
     */
    private function methodsReachedFrom(string $type): array
    {
        $methods = [];

        foreach ($this->composingTypes[$type] ?? [$type] as $composingType) {
            array_push($methods, ...($this->methodsByType[$composingType] ?? []));
        }

        return array_values(array_unique($methods));
    }

    /**
     * @return list<SourceEdit>
     */
    private function declarationEdits(ParsedFile $file, Stmt\Class_|Stmt\Trait_ $type, string $name): array
    {
        $edits = [];

        foreach ($type->getMethods() as $method) {
            if (! in_array($method->name->toString(), $this->methodsByType[$name] ?? [], true)) {
                continue;
            }

            $headerStart = $method->getStartFilePos();
            $header = substr($file->code, $headerStart, $method->name->getStartFilePos() - $headerStart);
            $staticAt = strrpos($header, 'static ');

            if ($staticAt !== false) {
                $edits[] = SourceEdit::between($headerStart + $staticAt, $headerStart + $staticAt + 7, '');
            }
        }

        return $edits;
    }

    /**
     * The self:: and static:: calls to the methods, outside attributes, as $this-> calls, and the static closures
     * around them without their static.
     *
     * @param  list<string>  $methods
     * @return list<SourceEdit>
     */
    private function callEdits(ParsedFile $file, Stmt\Class_|Stmt\Trait_ $type, array $methods): array
    {
        $finder = new NodeFinder();
        $inAttributes = $finder->findInstanceOf($finder->findInstanceOf([$type], Node\Attribute::class), Expr\StaticCall::class);
        $edits = [];
        $rewritten = [];

        foreach ($finder->findInstanceOf([$type], Expr\StaticCall::class) as $call) {
            $isRewritten = HandlerStaticMethodScan::isSelfCall($call)
                && in_array($call->name->toString(), $methods, true)
                && ! in_array($call, $inAttributes, true);

            if ($isRewritten && $this->liesInStaticMethod($call, $type)) {
                $this->leaveForHand($file, "{$call->name->toString()} called from a static method at line {$call->getStartLine()}");

                continue;
            }

            if ($isRewritten) {
                $edits[] = SourceEdit::between($call->class->getStartFilePos(), $call->name->getStartFilePos(), '$this->');
                $rewritten[] = $call;
            }
        }

        $closures = $finder->find([$type], static fn (Node $node) => ($node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction) && $node->static);

        foreach ($closures as $closure) {
            $readsInstance = $finder->findFirst([$closure], static fn (Node $node) => $node instanceof Expr\Variable && $node->name === 'this') !== null
                || array_any($rewritten, static fn (Expr\StaticCall $call) => $call->getStartFilePos() >= $closure->getStartFilePos() && $call->getEndFilePos() <= $closure->getEndFilePos());

            if ($readsInstance) {
                $edits[] = SourceEdit::between($closure->getStartFilePos(), $closure->getStartFilePos() + 7, '');
            }
        }

        return $edits;
    }

    /**
     * Whether the call lies in a method that stays static, where no $this reaches.
     */
    private function liesInStaticMethod(Expr\StaticCall $call, Stmt\Class_|Stmt\Trait_ $type): bool
    {
        $rewritten = $this->methodsByType[$type->namespacedName?->toString() ?? ''] ?? [];

        foreach ($type->getMethods() as $method) {
            $isInside = $call->getStartFilePos() >= $method->getStartFilePos() && $call->getEndFilePos() <= $method->getEndFilePos();

            if ($isInside) {
                return $method->isStatic() && ! in_array($method->name->toString(), $rewritten, true);
            }
        }

        return false;
    }

    /**
     * Calls from a class no handler is made of to a method this tool makes an instance method.
     */
    private function leaveOutsideCalls(ParsedFile $file, Stmt\Class_|Stmt\Trait_ $type): void
    {
        foreach (new NodeFinder()->findInstanceOf([$type], Expr\StaticCall::class) as $call) {
            $class = $call->class instanceof Node\Name ? $call->class->toString() : '';
            $method = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

            if (in_array($method, $this->methodsByType[$class] ?? [], true)) {
                $this->leaveForHand($file, "{$class}::{$method} called statically at line {$call->getStartLine()}");
            }
        }
    }
}

exit(new HandlerStaticMethodRewriter()->run($_SERVER['argv'] ?? []));
