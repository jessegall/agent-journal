<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Commands\UpdateDescribedService\UpdateDescribedServiceCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Http\Controllers\ApproveChangeController;
use Domain\Integrations\Http\Dialogs\ChangeReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposedChanges;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApproveChangeController::class)]
final class ApproveChangeControllerTest extends EngineTestCase
{
    use SeedsProposedChanges;

    public function test_the_change_becomes_the_next_version_with_the_key_it_had(): void
    {
        $proposal = $this->proposedChange();
        $reference = $this->account->secret_reference->get();
        $forecast = $this->nameOf($this->account, 'forecast');

        $this->approve($this->changeDraft($proposal))->assertSessionHasNoErrors();

        $account = $this->account->fresh();
        $version = $this->serviceOf($account)->versions()->newestNumberFirst()->firstOrFail();

        $this->assertSame(2, $this->serviceOf($account)->version);
        $this->assertSame($reference, $account->secret_reference->get());
        $this->assertSame($forecast, $this->nameOf($account, 'forecast'));
        $this->assertSame(IntegrationProposalStatus::Approved, $proposal->fresh()->status);
        $this->assertSame(2, $version->number);
        $this->assertSame($this->user->actorId(), $version->approver_actor_id);
        $this->assertSame($this->agent->actorId(), $version->proposer_actor_id->get());
        $this->assertSame(2, $this->serviceOf($account)->versions()->count());
    }

    public function test_a_change_of_a_version_that_is_no_longer_there_is_refused(): void
    {
        $draft = $this->changeDraft($this->proposedChange());

        $own = ServiceDraftData::from([
            ...$draft->all(),
            'proposalId' => null,
        ]);

        $this->dispatch(new UpdateDescribedServiceCommand(
            $this->serviceOf($this->account)->id,
            $own->toService('Weather', ActionChoiceData::from(['isAll' => true])),
        ));

        $this->withExceptionHandling();

        $this->approve($draft)->assertSessionHasErrors();

        $this->assertSame(2, $this->serviceOf($this->account)->version);
    }

    public function test_a_new_or_changed_action_that_writes_ends_allow_all_and_one_that_reads_does_not(): void
    {
        $this->startChanging();
        $this->dispatch(new SetChatAccountCommand($this->account->id, SetChatAccountData::new($this->chatId, ChatAccountAccess::AtOnce)));
        $this->proposeChange(['actions' => ['warnings']])->assertHasNoErrors();

        $this->approve($this->changeDraft($this->waitingChange()))->assertSessionHasNoErrors();

        $this->assertTrue($this->serviceOf($this->account)->isAllowedAnywhere());

        $this->proposeChange(['actions' => ['createAlert']])->assertHasNoErrors();

        $this->approve($this->changeDraft($this->waitingChange()))->assertSessionHasNoErrors();

        $this->assertFalse($this->serviceOf($this->account)->isAllowedAnywhere());
    }

    public function test_another_address_asks_the_key_before_the_review(): void
    {
        $proposal = $this->proposedChange([
            'openapi' => null,
            'address' => 'https://tools.weather.example/v2',
        ]);

        $this->post(route('integrations.proposals.review', $proposal->id))
            ->assertInertiaFlash('dialog.key', DialogReferenceData::to(ServiceSignInDialog::class)->key);

        $draft = $this->changeDraft($proposal);

        $this->withExceptionHandling();
        $this->approve($draft)->assertSessionHasErrors();
        $this->assertSame(self::WEATHER_URL, $this->serviceOf($this->account)->definition->destination);

        $this->post(route('integrations.services.sign-in', $draft->id), [
            'choice' => $draft->reading->signIns[0]->key,
            'values' => ['key' => 'another-fake-key'],
        ])->assertInertiaFlash('dialog.key', DialogReferenceData::to(ChangeReviewDialog::class)->key);

        $this->approve($draft)->assertSessionHasNoErrors();

        $this->assertSame(
            'https://tools.weather.example/v2',
            $this->serviceOf($this->account)->definition->destination,
        );
    }

    /**
     * The change that waits for the user.
     */
    private function waitingChange(): IntegrationProposal
    {
        return IntegrationProposal::query()->waiting()->sole();
    }

    /**
     * Approves the change on the page of the chat.
     */
    private function approve(ServiceDraftData $draft): TestResponse
    {
        return $this->from(url("/chats/{$this->chatId}"))
            ->post(route('integrations.services.approve-change', $draft->id));
    }
}
