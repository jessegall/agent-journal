<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageClassRoleScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class PageClassRolesTest extends TestCase
{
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

    /** @param list<string> $folders */
    private static function scan(array $folders): string
    {
        $findings = ArchitectureTester::findingsInFolders(PageClassRoleScan::class, $folders);

        return str_replace(base_path().'/', '', self::faultLines($findings));
    }
}
