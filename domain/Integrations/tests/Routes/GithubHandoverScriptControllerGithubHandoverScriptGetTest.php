<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'integrations.github-handover-script')]
final class GithubHandoverScriptControllerGithubHandoverScriptGetTest extends RouteEntryTestCase
{
    public function test_the_script_of_a_waiting_handover_carries_its_code_and_hands_over_to_the_journal(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubHandover('Owner');
        $address = route('integrations.github-handover-script', ['code' => IntegrationFixtureBuilder::HANDOVER_CODE]);

        $script = (string) $this->get($address)->assertOk()->getContent();

        $this->assertStringContainsString(IntegrationFixtureBuilder::HANDOVER_CODE, $script);
        $this->assertStringContainsString(route('integrations.github-handover'), $script);
    }

    public function test_the_code_reaches_curl_only_through_a_descriptor_and_curl_reads_no_config_or_proxy(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubHandover('Owner');
        $address = route('integrations.github-handover-script', ['code' => IntegrationFixtureBuilder::HANDOVER_CODE]);

        $script = (string) $this->get($address)->assertOk()->getContent();
        $code = preg_quote(IntegrationFixtureBuilder::HANDOVER_CODE, '/');

        $this->assertSame(1, substr_count($script, IntegrationFixtureBuilder::HANDOVER_CODE));
        $this->assertMatchesRegularExpression("/^Authorization:\\sBearer\\s{$code}$/m", $script);
        $this->assertMatchesRegularExpression('/curl\\s-q\\s.*--noproxy/', $script);
    }

    public function test_a_code_no_handover_waits_on_is_not_found(): void
    {
        $address = route('integrations.github-handover-script', ['code' => IntegrationFixtureBuilder::HANDOVER_CODE]);

        $this->get($address)->assertNotFound();
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubHandover('Owner');

        return RouteCall::as(Caller::Public)->parameters(['code' => IntegrationFixtureBuilder::HANDOVER_CODE]);
    }
}
