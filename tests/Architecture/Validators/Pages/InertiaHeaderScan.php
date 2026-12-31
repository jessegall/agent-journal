<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Inertia\Support\Header;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines on which a test names an Inertia request header by hand, as a string or through Inertia's Header class.
 *
 * @extends CodeValidator<int>
 */
final readonly class InertiaHeaderScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'inertia-header-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $names = NodeIndex::findOfTypes(
            $file->statements,
            [Node\Scalar\String_::class, Node\Expr\ClassConstFetch::class],
            self::namesInertiaHeader(...),
        );
        $lines = array_unique(array_map(fn (Node $name) => $name->getStartLine(), $names));

        sort($lines);

        return $lines;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function namesInertiaHeader(Node $node): bool
    {
        return match (true) {
            $node instanceof String_ => str_starts_with(strtolower($node->value), strtolower(Header::INERTIA)),
            $node instanceof ClassConstFetch => $node->class instanceof Name
                && $node->class->toString() === Header::class,
            default => false,
        };
    }

    // ----------[ Tests ]----------

    /**
     * A test reaches an Inertia page through assertInertia and its reloads, never through headers it builds.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string FIXTURES = 'tests/Fixtures/NativeDelivery/PageTests';

            /**
             * The text of a test that may name an Inertia header; only such a test is parsed.
             */
            private const string NAMES_A_HEADER = '/x-inertia|Support\\\\Header/i';

            /**
             * The one trait that sends what the browser sends as it opens a page from another one.
             */
            private const string BROWSER_VISITS = 'Support/SwitchesPages.php';

            public function test_no_test_builds_an_inertia_header_by_hand(): void
            {
                $tests = Finder::create()->files()->name('*.php')
                    ->in([base_path('tests'), ...DomainFileReader::domainFolders('tests')])
                    ->exclude(['Architecture', 'Fixtures'])
                    ->notPath(self::BROWSER_VISITS)
                    ->contains(self::NAMES_A_HEADER);

                $paths = array_map(fn ($test) => $test->getPathname(), iterator_to_array($tests, false));

                $this->assertNoResults(self::scan($paths));
            }

            public function test_a_hand_built_header_is_found_at_its_line(): void
            {
                $this->assertSame(
                    implode("\n", [
                        self::FIXTURES.'/HandBuiltHeader.php:16',
                        self::FIXTURES.'/HandBuiltHeader.php:17',
                        self::FIXTURES.'/HandBuiltHeader.php:24',
                    ]),
                    self::scan([base_path(self::FIXTURES.'/HandBuiltHeader.php')]),
                );
            }

            public function test_a_native_reload_has_no_finding(): void
            {
                $this->assertSame('', self::scan([base_path(self::FIXTURES.'/NativeReload.php')]));
            }

            /**
             * @param  list<string>  $paths
             */
            private static function scan(array $paths): string
            {
                $findings = CodeValidatorRegistry::findingsByFile(new InertiaHeaderScan(), $paths);

                return str_replace(base_path().'/', '', self::faultLines($findings));
            }
        };
    }
}
