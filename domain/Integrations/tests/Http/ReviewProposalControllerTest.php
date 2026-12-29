<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Http\Controllers\ReviewProposalController;
use Domain\Integrations\Http\Dialogs\ProposalReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReviewProposalController::class)]
final class ReviewProposalControllerTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_it_asks_the_key_first_and_a_service_without_one_goes_straight_to_the_review(): void
    {
        $proposal = $this->proposal();

        $this->post(route('integrations.proposals.review', $proposal->id))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('dialog.key', DialogReferenceData::to(ServiceSignInDialog::class)->key);

        $this->propose(['openapi' => $this->weatherSpecification(['security' => []])])->assertHasNoErrors();

        $keyless = IntegrationProposal::query()->waiting()->sole();

        $this->post(route('integrations.proposals.review', $keyless->id))
            ->assertInertiaFlash('dialog.key', DialogReferenceData::to(ProposalReviewDialog::class)->key);

        $this->assertSame(0, IntegrationAccount::query()->count());
    }

    public function test_another_user_reviews_it_too_and_only_while_it_waits(): void
    {
        $proposal = $this->proposal();

        $this->withExceptionHandling();

        $address = route('integrations.proposals.review', $proposal->id);

        $this->actingAs($this->newActor())->post($address)->assertSessionHasNoErrors();

        $this->actingAs($this->user);

        $this->asActor(
            $this->user,
            fn (): mixed => $this->dispatch(new RefuseIntegrationProposalCommand($proposal->id)),
        );

        $this->post($address)->assertSessionHasErrors();
    }
}
