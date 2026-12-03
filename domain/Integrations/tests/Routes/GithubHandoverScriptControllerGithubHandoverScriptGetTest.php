<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtures;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'integrations.github-handover-script')]
final class GithubHandoverScriptControllerGithubHandoverScriptGetTest extends RouteEntryTestCase
{
    public function test_the_script_of_a_waiting_handover_carries_its_code_and_hands_over_to_this_journal(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtures::class)->githubHandover('Owner');
        $address = route('integrations.github-handover-script', ['code' => IntegrationFixtures::HANDOVER_CODE]);

        $script = (string) $this->get($address)->assertOk()->getContent();

        $this->assertStringContainsString(IntegrationFixtures::HANDOVER_CODE, $script);
        $this->assertStringContainsString(route('integrations.github-handover'), $script);
    }

    public function test_a_code_no_handover_waits_on_is_not_found(): void
    {
        $address = route('integrations.github-handover-script', ['code' => IntegrationFixtures::HANDOVER_CODE]);

        $this->get($address)->assertNotFound();
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->fixtures(IntegrationFixtures::class)->githubHandover('Owner');

        return RouteCall::as(Caller::Public)->parameters(['code' => IntegrationFixtures::HANDOVER_CODE]);
    }
}
