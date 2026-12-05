<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Http\Pages\PageObject;
use App\Support\Reflection\Reflector;
use Inertia\Inertia;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Where a file renders a page past JournalController::renderPage, by line: Inertia's render called, a page object
 * built with from() or new, or a method typed to return a page object.
 *
 * @implements FileScan<int>
 */
final readonly class PageRendersByHand implements FileScan
{
    /**
     * What the code calls Inertia's response factory.
     */
    private const string FACTORY = 'inertia';

    public function key(): string
    {
        return 'page-renders-by-hand-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $methods = $finder->findInstanceOf($file->statements, ClassMethod::class);
        $typed = array_filter($methods, $this->returnsPageObject(...));
        $calls = $finder->find($file->statements, $this->rendersByHand(...));
        $lines = array_map($this->lineOf(...), [...$typed, ...$calls]);
        sort($lines);

        return array_values(array_unique($lines));
    }

    private function returnsPageObject(ClassMethod $method): bool
    {
        $returnType = $method->returnType === null ? [] : [$method->returnType];
        $names = new NodeFinder()->findInstanceOf($returnType, Name::class);

        return array_any($names, $this->namesPageObject(...));
    }

    private function rendersByHand(Node $node): bool
    {
        if ($node instanceof New_) {
            return $node->class instanceof Name && $this->namesPageObject($node->class);
        }

        if ($node instanceof StaticCall) {
            return $node->class instanceof Name && $this->isPageCall($node->class, $node->name);
        }

        return $node instanceof MethodCall && $this->isRender($node->name) && $this->isFactory($node->var);
    }

    /**
     * Inertia's facade rendering, or a page object made with from().
     */
    private function isPageCall(Name $class, Node $method): bool
    {
        $isInertiaRender = $class->toString() === Inertia::class && $this->isRender($method);
        $isPageMade = $this->namesPageObject($class) && $method instanceof Identifier && $method->toString() === 'from';

        return $isInertiaRender || $isPageMade;
    }

    private function namesPageObject(Name $name): bool
    {
        return Reflector::matchesType($name->toString(), PageObject::class);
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
