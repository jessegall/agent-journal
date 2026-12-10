<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\PageObject;
use App\Engine\Reflection\Reflector;
use Inertia\Inertia;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\ScanCache\ScanCache;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Where a file renders a page past JournalController::renderPage, by line: Inertia's render called, a page object
 * built with from() or new, a method typed to return a page object, extra props assembled by hand (an extraProps
 * method, variable or argument), and a page object that overrides toResponse.
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class PageRendersByHand extends ArchitectureValidator
{
    /**
     * What the code calls Inertia's response factory.
     */
    private const string FACTORY = 'inertia';

    /**
     * What the code calls the extra props a page is handed beside its declared ones.
     */
    private const string EXTRA_PROPS = 'extraProps';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'page-renders-by-hand-3';
    }

    public function collect(ParsedFile $file): array
    {
        $methods = NodeIndex::findInstanceOf($file->statements, ClassMethod::class);
        $typed = array_filter($methods, $this->returnsPageObject(...));
        $assemblers = array_filter($methods, $this->isExtraPropsMethod(...));
        $calls = NodeIndex::find($file->statements, $this->rendersByHand(...));
        $nodeLines = array_map($this->lineOf(...), [...$typed, ...$assemblers, ...$calls]);
        $lines = [...$nodeLines, ...new PageResponseOverrideScan()->collect($file)];
        sort($lines);

        return array_values(array_unique($lines));
    }

    private function isExtraPropsMethod(ClassMethod $method): bool
    {
        return $method->name->toString() === self::EXTRA_PROPS;
    }

    private function returnsPageObject(ClassMethod $method): bool
    {
        $returnType = $method->returnType === null ? [] : [$method->returnType];
        $names = NodeIndex::findInstanceOf($returnType, Name::class);

        return array_any($names, $this->namesPageObject(...));
    }

    private function rendersByHand(Node $node): bool
    {
        if ($node instanceof Arg) {
            return $node->name?->toString() === self::EXTRA_PROPS;
        }

        if ($node instanceof Variable) {
            return $node->name === self::EXTRA_PROPS;
        }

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
     * A controller renders a page only through JournalController::renderPage: it never calls Inertia's render, builds
     * a page object, returns one or assembles extra props, and no page object overrides toResponse.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            private const string HOW_TO_FIX = 'Extend JournalController and return '
                .'$this->renderPage(XPage::class, ...$payload):';

            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a render call a built page object and a page object return of any page are found and render page is not', ['tests/Deprecated/Fixtures/PageActions/Controllers'], [12, 14, 19, 25, 17, 22])];
            }

            #[TimeLimit(seconds: 15, reason: 'It reads every controller file.')]
            public function test_every_controller_renders_its_page_through_render_page(): void
            {
                $folders = [base_path('app/Http/Controllers'), ...DomainFileReader::domainFolders('src/Http/Controllers')];
                $renders = array_filter(ArchitectureTester::findingsInFolders(PageRendersByHand::class, $folders));
                $base = Reflector::of(JournalController::class)->fileName()->get();
                unset($renders[$base]);

                $this->assertNoResults(array_keys($renders), self::HOW_TO_FIX);
            }

            public function test_no_page_object_overrides_to_response(): void
            {
                $folders = [base_path('app/Http/Pages'), ...DomainFileReader::domainFolders('src/Http/Pages')];
                $overrides = array_filter(ScanCache::findingsInFolders(new PageResponseOverrideScan(), $folders));

                $this->assertNoResults(self::faultLines($overrides), self::HOW_TO_FIX);
            }

            public function test_a_page_that_overrides_to_response_is_found_and_a_page_with_a_declared_title_passes(): void
            {
                $folder = base_path('tests/Deprecated/Fixtures/NativeDelivery');
                $rendering = "{$folder}/RenderingPage.php";
                $declared = "{$folder}/DeclaredPage.php";

                $found = ArchitectureTester::findingsByFile(PageRendersByHand::class, [$rendering, $declared]);

                $this->assertArrayHasKey($rendering, $found);
                $this->assertSame([22], $found[$rendering]);
                $this->assertArrayHasKey($declared, $found);
                $this->assertSame([], $found[$declared]);
            }
        };
    }
}
