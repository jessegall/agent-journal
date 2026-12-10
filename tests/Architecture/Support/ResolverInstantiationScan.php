<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\Contracts\Resolver;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every class a file makes with new, by its line: what ResolverInstantiationTest reads to find a resolver made with
 * new instead of by the resolver factory.
 *
 * @extends ArchitectureValidator<array{line: int, class: string}>
 */
final readonly class ResolverInstantiationScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'resolver-instantiation-1';
    }

    public function collect(ParsedFile $file): array
    {
        $made = NodeIndex::findInstanceOf($file->statements, New_::class);
        $named = array_filter($made, self::namesItsClass(...));

        return array_values(array_map(self::findingOf(...), $named));
    }

    private static function namesItsClass(New_ $made): bool
    {
        return $made->class instanceof Name;
    }

    /**
     * @return array{line: int, class: string}
     */
    private static function findingOf(New_ $made): array
    {
        $class = $made->class instanceof Name ? $made->class->toString() : '';

        return ['line' => $made->getStartLine(), 'class' => $class];
    }

    // ----------[ Tests ]----------

    /**
     * A resolver is made by its named maker through the resolver factory, so its constructor gets what it uses injected;
     * only a callback resolver and the anonymous classes of the record makers are made with new.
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
                return [new FixtureCase('a resolver made with new is found and one the factory makes is not', ['tests/Fixtures/ResolverInstantiation'], [['line' => 18, 'class' => 'Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver'], ['line' => 28, 'class' => 'App\Support\Resolver\CallbackResolver']]), new FixtureCase('no code makes a resolver with new', ['tests/Fixtures/ResolverInstantiation'], [['line' => 18, 'class' => 'Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver'], ['line' => 28, 'class' => 'App\Support\Resolver\CallbackResolver']])];
            }

            private const string FIXTURES = 'tests/Fixtures/ResolverInstantiation';

            public function test_a_resolver_made_with_new_is_found_and_one_the_factory_makes_is_not(): void
            {
                $found = self::resolversMadeWithNewIn([base_path(self::FIXTURES)]);

                $this->assertSame(['NoteCount.php:18' => NoteCountResolver::class], $found);
            }

            public function test_no_code_makes_a_resolver_with_new(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::resolversMadeWithNewIn($folders), 'Make a resolver through its named maker.');
            }

            /**
             * @param  list<string>  $folders
             * @return array<string, string>
             */
            private static function resolversMadeWithNewIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(ResolverInstantiationScan::class, $folders) as $path => $findings) {
                    foreach ($findings as $finding) {
                        if (self::isResolverMadeWithNew($finding['class'])) {
                            $location = basename($path).':'.$finding['line'];
                            $found[$location] = $finding['class'];
                        }
                    }
                }

                return $found;
            }

            private static function isResolverMadeWithNew(string $class): bool
            {
                if ($class === CallbackResolver::class) {
                    return false;
                }

                return Reflector::extendsType($class, Resolver::class);
            }
        };
    }
}
