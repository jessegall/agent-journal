<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Integrations\Http\Pages\IntegrationProposalPage;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationProposalPage::class)]
final class IntegrationProposalPageTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_the_user_sees_what_is_proposed_and_someone_else_sees_nothing(): void
    {
        $proposal = $this->proposal();
        $address = route('integrations.proposals.show', $proposal->id);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', 'Weather')
            ->where('decision.address', self::WEATHER_URL)
            ->where('decision.reason', 'Look up the weather')
            ->where('decision.facts', '1 without asking · 1 needs approval · Key needed')
            ->where('decision.review.label', __('integrations.proposal.review')));

        $this->withExceptionHandling();

        $this->actingAs($this->newActor())->get($address)->assertNotFound();
    }
}
