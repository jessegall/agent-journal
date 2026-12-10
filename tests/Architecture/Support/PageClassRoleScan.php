<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use PhpParser\Node\Stmt\Class_;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Resource;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Throwable;

/**
 * @extends ArchitectureValidator<string>
 */
final readonly class PageClassRoleScan extends ArchitectureValidator
{
    /** @var list<class-string> */
    private const array PAGE_CLASSES = [PageObject::class, Resolver::class, Data::class, Resource::class, Throwable::class];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'page-class-role';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name !== null && ! array_any(self::PAGE_CLASSES, fn (string $base) => ParsedFile::matchesType($name, $base))) {
                $findings[] = $class->getStartLine()."\tMove {$name} beside the code it supports.";
            }
        }

        return $findings;
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                return [new FixtureCase('a formatter is reported and a data class is allowed', ['tests/Deprecated/Fixtures/PageClassRoles'], ['7	Move Tests\Fixtures\PageClassRoles\NoteFormatter beside the code it supports.'])];
            }

            #[TimeLimit(seconds: 15, reason: 'Reads every Core and domain page class.')]
            public function test_pages_hold_page_objects_resolvers_and_data(): void
            {
                $domains = DomainFileReader::domainFolders('src/Http/Pages');

                $this->assertNoResults(self::scan([app_path('Http/Pages'), ...$domains]));
            }

            public function test_a_formatter_is_reported_and_a_data_class_is_allowed(): void
            {
                $fixture = 'tests/Deprecated/Fixtures/PageClassRoles';
                $findings = self::scan([base_path($fixture)]);

                $this->assertSame("{$fixture}/NoteFormatter.php:7", explode("\t", $findings, 2)[0]);
            }

            /** @param list<string> $folders */
            private static function scan(array $folders): string
            {
                $findings = ArchitectureTester::findingsInFolders(PageClassRoleScan::class, $folders);

                return str_replace(base_path().'/', '', self::faultLines($findings));
            }
        };
    }
}
