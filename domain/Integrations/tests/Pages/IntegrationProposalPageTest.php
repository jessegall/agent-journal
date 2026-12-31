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

    public function test_every_user_sees_what_is_proposed(): void
    {
        $proposal = $this->proposal();
        $address = route('integrations.proposals.show', $proposal->id);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', 'Weather')
            ->where('decision.address', self::WEATHER_URL)
            ->where('decision.reason', 'Look up the weather')
            ->where('decision.facts', implode(' · ', [
                __('integrations.proposal.count_at_once', ['count' => 1]),
                trans_choice('integrations.proposal.count_asking', 1),
                __('integrations.proposal.key_needed'),
            ]))
            ->where('decision.review.label', __('integrations.proposal.review')));

        $this->actingAs($this->newActor())->get($address)->assertOk();
    }
}
