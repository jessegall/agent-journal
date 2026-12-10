<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\DependsOnResultScan;
use Tests\Architecture\Support\DomainSwitchQuestionScan;
use Tests\Architecture\Support\OptionalDomainUseScan;
use Tests\Architecture\TestCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A domain uses a domain it optionally requires only from handlers and listeners marked #[DependsOn], such a handler
 * returns nothing, and no domain code asks whether a domain is on.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class OptionalDomainsTest extends TestCase
{
    private const string FIXTURES = 'Fixtures/Architecture/OptionalDomains';

    private const string NOTIFICATIONS = 'Tests\Fixtures\Architecture\OptionalDomains\Notifications';

    public function test_only_marked_classes_name_an_optional_domain(): void
    {
        $findings = ArchitectureTester::findings(new OptionalDomainUseScan([]), DomainFileReader::in([app_path()]));

        foreach ($this->app->make(DomainRegistry::class)->all() as $entry) {
            $scan = new OptionalDomainUseScan(self::optionalNamespacesOf($entry));
            $files = DomainFileReader::in([$entry->folder]);
            array_push($findings, ...ArchitectureTester::findings($scan, $files));
        }

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_an_unmarked_use_and_a_mark_on_a_domain_that_is_not_optional_are_found(): void
    {
        $folder = dirname(__DIR__).'/'.self::FIXTURES.'/Reports';
        $scan = new OptionalDomainUseScan([self::NOTIFICATIONS.'\NotificationsDomain' => self::NOTIFICATIONS]);
        $files = ["{$folder}/MarkedListener.php", "{$folder}/RequiredMark.php", "{$folder}/UnmarkedListener.php"];
        $findings = ArchitectureTester::findings($scan, $files);

        $expected = ["{$folder}/RequiredMark.php:10", "{$folder}/UnmarkedListener.php:11", "{$folder}/UnmarkedListener.php:13"];

        $this->assertSame($expected, self::locationsOf($findings));
    }

    public function test_a_handler_marked_depends_on_returns_nothing(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findings(DependsOnResultScan::class, DomainFileReader::in($folders));

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_a_marked_handler_that_returns_a_value_is_found(): void
    {
        $folder = dirname(__DIR__).'/'.self::FIXTURES.'/Commands';
        $files = ["{$folder}/ValueHandler.php", "{$folder}/QuietHandler.php"];
        $findings = ArchitectureTester::findings(DependsOnResultScan::class, $files);

        $this->assertSame(["{$folder}/ValueHandler.php:13"], self::locationsOf($findings));
    }

    public function test_no_domain_code_reads_whether_a_domain_is_on(): void
    {
        $findings = ArchitectureTester::findings(DomainSwitchQuestionScan::class, DomainFileReader::in(DomainFileReader::domainCode()));

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_code_that_reads_whether_a_domain_is_on_is_found(): void
    {
        $fixture = dirname(__DIR__).'/'.self::FIXTURES.'/Reports/SwitchValidator.php';
        $findings = ArchitectureTester::findings(DomainSwitchQuestionScan::class, [$fixture]);

        $this->assertSame(["{$fixture}:7", "{$fixture}:11"], self::locationsOf($findings));
    }

    /**
     * Each domain the entry optionally requires, by its namespace: the namespace its Domain class sits in, read from
     * the class name so a domain removed from disk still counts.
     *
     * @return array<string, string>
     */
    private static function optionalNamespacesOf(DomainEntry $entry): array
    {
        $namespaces = [];

        foreach ($entry->optionalRequires as $domainClass) {
            $namespaces[$domainClass] = substr($domainClass, 0, (int) strrpos($domainClass, '\\'));
        }

        return $namespaces;
    }
}
