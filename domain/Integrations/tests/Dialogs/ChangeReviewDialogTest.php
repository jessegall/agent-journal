<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use Closure;
use Domain\Integrations\Commands\UpdateDescribedService\UpdateDescribedServiceCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Dialogs\ChangeReviewDialog;
use Domain\Integrations\Tests\Support\SeedsProposedChanges;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeReviewDialog::class)]
final class ChangeReviewDialogTest extends EngineTestCase
{
    use SeedsProposedChanges;

    public function test_it_shows_what_is_changed_new_and_unchanged_with_the_old_beside_the_new(): void
    {
        $draft = $this->changeDraft($this->proposedChange());

        $this->assertReview($draft, static fn (AssertableInertia $page) => $page
            ->where('dialog.shownStep', null)
            ->where('dialog.changeForm.name.previous', null)
            ->where('dialog.changeForm.address.previous', null)
            ->where('dialog.changeForm.address.text', self::WEATHER_URL)
            ->where('dialog.changeForm.changes.0.key', 'createAlert')
            ->where('dialog.changeForm.changes.0.change', __('integrations.action_change.changed'))
            ->where('dialog.changeForm.changes.0.isOpen', true)
            ->where('dialog.changeForm.changes.0.lines', static fn ($lines): bool => (
                $lines->where('name', 'level')->pluck('text', 'change')->all() === [
                    'removed' => self::levelUpTo(5),
                    'added' => self::levelUpTo(9),
                ]
            ))
            ->where('dialog.changeForm.changes.1.key', 'warnings')
            ->where('dialog.changeForm.changes.1.change', __('integrations.action_change.new'))
            ->where('dialog.changeForm.unchanged.0.key', 'forecast')
            ->where('dialog.changeForm.unchangedLabel', __('integrations.action_change.count_unchanged', ['count' => 1]))
            ->where('dialog.changeForm.notice', null)
            ->where('dialog.changeForm.canApprove', true));
    }

    public function test_a_newer_change_leaves_only_the_button_to_it(): void
    {
        $draft = $this->changeDraft($this->proposedChange());

        $this->proposeChange([
            'openapi' => null,
            'removeActions' => ['createAlert'],
        ])->assertHasNoErrors();

        $this->assertReview($draft, static fn (AssertableInertia $page) => $page
            ->where('dialog.changeForm.canApprove', false)
            ->where('dialog.changeForm.notice.next.label', __('integrations.change_review.show_new')));
    }

    public function test_an_integration_the_user_changed_since_leaves_nothing_to_approve(): void
    {
        $draft = $this->changeDraft($this->proposedChange());
        $own = $this->weatherDraft($this->weatherSpecification(), new Some($this->account));

        $this->dispatch(new UpdateDescribedServiceCommand(
            $this->serviceOf($this->account)->id,
            $own->toService('Weather', ActionChoiceData::from(['isAll' => true])),
        ));

        $this->assertReview($draft, static fn (AssertableInertia $page) => $page
            ->where('dialog.changeForm.canApprove', false)
            ->where('dialog.changeForm.notice.text', __('integrations.change_review.you_changed', [
                'name' => 'Weather',
            ]))
            ->where('dialog.changeForm.notice.next', null)
            ->has('dialog.changeForm.notice.time'));
    }

    /**
     * The words of the level argument, which starts at 1.
     */
    private static function levelUpTo(int $highest): string
    {
        return implode(', ', [
            __('integrations.field_types.integer'),
            __('integrations.field_types.minimum', ['number' => 1]),
            __('integrations.field_types.maximum', ['number' => $highest]),
        ]);
    }

    /**
     * What the dialog of the draft shows over the chat, without the key of the service.
     *
     * @param  ServiceDraftData  $draft
     * @param  Closure(AssertableInertia): AssertableInertia  $expected
     */
    private function assertReview(ServiceDraftData $draft, Closure $expected): void
    {
        $dialog = DialogReferenceData::forRecord(ChangeReviewDialog::class, $draft->id);
        $values = $this->assertDialog(route('integrations.index'), $dialog, $expected);

        $this->assertStringNotContainsString(self::WEATHER_KEY, json_encode($values, JSON_THROW_ON_ERROR));
    }
}
