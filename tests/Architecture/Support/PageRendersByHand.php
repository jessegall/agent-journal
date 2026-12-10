<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Http\Pages\PageObject;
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
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Where a file renders a page past JournalController::renderPage, by line: Inertia's render called, a page object
 * built with from() or new, or a method typed to return a page object.
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class PageRendersByHand extends ArchitectureValidator
{
    /**
     * What the code calls Inertia's response factory.
     */
    private const string FACTORY = 'inertia';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'page-renders-by-hand-2';
    }

    public function collect(ParsedFile $file): array
    {
        $methods = NodeIndex::findInstanceOf($file->statements, ClassMethod::class);
        $typed = array_filter($methods, $this->returnsPageObject(...));
        $calls = NodeIndex::find($file->statements, $this->rendersByHand(...));
        $lines = array_map($this->lineOf(...), [...$typed, ...$calls]);
        sort($lines);

        return array_values(array_unique($lines));
    }

    private function returnsPageObject(ClassMethod $method): bool
    {
        $returnType = $method->returnType === null ? [] : [$method->returnType];
        $names = NodeIndex::findInstanceOf($returnType, Name::class);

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
        return ParsedFile::matchesType($name->toString(), PageObject::class);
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

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a render call a built page object and a page object return of any page are found and render page is not', ['tests/Fixtures/PageActions/Controllers'], [12, 14, 19, 25, 17, 22])];
            }
        };
    }
}
