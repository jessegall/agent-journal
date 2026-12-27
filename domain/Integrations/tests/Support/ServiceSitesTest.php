<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Support\ServiceSites;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServiceSites::class)]
final class ServiceSitesTest extends EngineTestCase
{
    /**
     * @param  string  $host
     * @param  list<string>  $sites
     */
    #[TestWith(['mcp.sentry.dev', ['mcp.sentry.dev', 'sentry.dev']])]
    #[TestWith(['weather.example', ['weather.example']])]
    #[TestWith(['tools.team.example', ['tools.team.example', 'team.example']])]
    #[TestWith(['calendarmcp.googleapis.com', ['calendar.google.com', 'www.google.com']])]
    #[TestWith(['gmailmcp.googleapis.com', ['mail.google.com', 'www.google.com']])]
    #[TestWith(['people.googleapis.com', ['contacts.google.com', 'www.google.com']])]
    public function test_the_site_of_a_service_is_looked_at_as_well(string $host, array $sites): void
    {
        $this->assertSame($sites, ServiceSites::of($host));
    }
}
