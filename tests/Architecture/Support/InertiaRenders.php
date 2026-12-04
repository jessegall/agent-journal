<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Inertia\Inertia;
use Inertia\Response;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * Where a file renders an Inertia page itself, by line: a method typed to return Inertia's response, a call of the
 * response factory's render, or the Inertia facade's render. A page action returns its page object instead.
 *
 * @implements FileScan<int>
 */
final readonly class InertiaRenders implements FileScan
{
    /**
     * What the code calls Inertia's response factory.
     */
    private const string FACTORY = 'inertia';

    public function key(): string
    {
        return 'inertia-renders-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $methods = $finder->findInstanceOf($file->statements, ClassMethod::class);
        $typed = array_filter($methods, $this->returnsInertiaResponse(...));
        $calls = $finder->find($file->statements, $this->rendersPage(...));
        $lines = array_map($this->lineOf(...), [...$typed, ...$calls]);
        sort($lines);

        return array_values(array_unique($lines));
    }

    private function returnsInertiaResponse(ClassMethod $method): bool
    {
        $returnType = $method->returnType === null ? [] : [$method->returnType];
        $names = new NodeFinder()->findInstanceOf($returnType, Name::class);

        return array_any($names, $this->namesInertiaResponse(...));
    }

    private function namesInertiaResponse(Name $name): bool
    {
        return $name->toString() === Response::class;
    }

    private function rendersPage(Node $node): bool
    {
        if ($node instanceof StaticCall) {
            return $node->class instanceof Name && $node->class->toString() === Inertia::class && $this->isRender($node->name);
        }

        return $node instanceof MethodCall && $this->isRender($node->name) && $this->isFactory($node->var);
    }

    private function isRender(Node $name): bool
    {
        return $name instanceof Identifier && $name->toString() === 'render';
    }

    /**
     * The response factory as the code names it: a property or a variable called inertia.
     */
    private function isFactory(Node $receiver): bool
    {
        $isNamed = $receiver instanceof PropertyFetch || $receiver instanceof Variable;
        $name = $isNamed ? $receiver->name : null;

        return ($name instanceof Identifier && $name->toString() === self::FACTORY) || $name === self::FACTORY;
    }

    private function lineOf(Node $node): int
    {
        return $node->getStartLine();
    }
}
