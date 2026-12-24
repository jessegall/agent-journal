<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\PageObject;
use Override;
use PhpParser\Node\Stmt\Class_;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Resource;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Throwable;

/**
 * @extends CodeValidator<string>
 */
final readonly class PageClassRoleScan extends CodeValidator
{
    /**
     * @var list<class-string>
     */
    private const array PAGE_CLASSES = [
        PageObject::class,
        PageResolver::class,
        Data::class,
        Resource::class,
        Throwable::class,
    ];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'page-class-role-3';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name !== null && ! array_any(self::PAGE_CLASSES, ParsedFile::matchesType($name, ?))) {
                $findings[] = $class->getStartLine()."\tMove {$name} beside the code it supports.";
            }
        }

        return $findings;
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a formatter is reported and a data class is allowed', ['tests/Fixtures/PageClassRoles'], [
                        '7	Move Tests\Fixtures\PageClassRoles\NoteFormatter beside the code it supports.',
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'Reads every Core and domain page class.')]
            public function test_pages_hold_page_objects_resolvers_and_data(): void
            {
                $domains = DomainFileReader::domainFolders('src/Http/Pages');

                $this->assertNoResults(self::scan([app_path('Http/Pages'), ...$domains]));
            }

            public function test_a_formatter_is_reported_and_a_data_class_is_allowed(): void
            {
                $fixture = 'tests/Fixtures/PageClassRoles';
                $findings = self::scan([base_path($fixture)]);

                $this->assertSame("{$fixture}/NoteFormatter.php:7", explode("\t", $findings, 2)[0]);
            }

            /**
             * @param  list<string>  $folders
             */
            private static function scan(array $folders): string
            {
                $findings = CodeValidatorRegistry::findingsInFolders(PageClassRoleScan::class, $folders);

                return str_replace(base_path().'/', '', self::faultLines($findings));
            }
        };
    }
}
