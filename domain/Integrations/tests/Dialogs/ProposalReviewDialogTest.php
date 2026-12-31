<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Dialogs\ProposalReviewDialog;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProposalReviewDialog::class)]
final class ProposalReviewDialogTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_it_shows_the_actions_that_run_at_once_apart_from_those_that_ask(): void
    {
        $draft = ServiceDraftData::ofProposal($this->proposal());
        $signedIn = $draft->withSignIn($draft->reading->signIns[0]->key, $this->weatherSignIn());

        $this->drafts()->keep($signedIn);

        $dialog = DialogReferenceData::forRecord(ProposalReviewDialog::class, $draft->id);

        $values = $this->assertDialog(url(
            route('integrations.index'),
        ), $dialog, static fn (AssertableInertia $page) => $page
            ->where('dialog.shownStep.step', 2)
            ->where('dialog.proposalForm.name', 'Weather')
            ->where('dialog.proposalForm.address', self::WEATHER_URL)
            ->where('dialog.proposalForm.groups.0.title', __('integrations.proposal_review.at_once'))
            ->where('dialog.proposalForm.groups.0.actions.0.key', 'forecast')
            ->where('dialog.proposalForm.groups.0.actions.0.reason', null)
            ->where('dialog.proposalForm.groups.1.actions.0.key', 'createAlert')
            ->where('dialog.proposalForm.groups.1.actions.0.request', 'POST /alerts')
            ->where('dialog.proposalForm.groups.1.actions.0.fields.0.type', __('integrations.field_types.string'))
            ->where('dialog.proposalForm.groups.1.actions.0.fields.1.type', implode(', ', [
                __('integrations.field_types.integer'),
                __('integrations.field_types.minimum', ['number' => 1]),
                __('integrations.field_types.maximum', ['number' => 5]),
            ])));

        $this->assertStringNotContainsString(self::WEATHER_KEY, json_encode($values, JSON_THROW_ON_ERROR));
    }
}
