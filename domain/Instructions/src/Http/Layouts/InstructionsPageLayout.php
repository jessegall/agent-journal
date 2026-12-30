<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Pages\Concerns\HasPublicationReview;
use App\Http\Publishing\PublicationReviewDialog;
use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Events\ShippedInstructionEvent;
use Domain\Instructions\Http\Dialogs\InstructionPreviewDialog;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Support\InstructionUploadForm;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every piece of instructions users wrote, newest first: the list every instructions page shows.
 *
 * @extends ListPageLayout<UserInstruction>
 */
#[Dialog(InstructionPreviewDialog::class, PublicationReviewDialog::class)]
abstract class InstructionsPageLayout extends ListPageLayout
{
    use HasPublicationReview;

    #[Hidden, FromContainer(InstructionComposer::class)]
    public InstructionComposer $composer;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('instructions.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        $instructions = UserInstruction::reachableQuery()->written()->with('changedInstruction');

        return new ListQuery($instructions->newestNumberFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function statusType(): Option
    {
        return new Some(InstructionStatus::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(
            Icon::Journal,
            __('instructions.empty_notice.title'),
            __('instructions.empty_notice.text'),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::post(
            __('instructions.actions.label'),
            ReaderActionAddress::withoutRecord(DraftUserInstructionCommand::class, ReaderActionAddress::QUIET),
        );

        $upload = PageActionData::dialog(__('instructions.actions.upload'), InstructionUploadForm::dialog());

        $preview = PageActionData::dialog(
            __('core.instructions.preview.open'),
            DialogReferenceData::to(InstructionPreviewDialog::class),
        );

        return PageActionSetData::withMenu($primary, [$upload, $preview]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function creationForms(): array
    {
        return [InstructionUploadForm::at(route('instructions.upload'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('instructions.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('instructions.landing.way_line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function hasMoreThanRecords(): bool
    {
        return true;
    }

    /**
     * Its landing page shows the shipped pieces, so only a change of one of those changes it.
     */
    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [ShippedInstructionEvent::class];
    }

    /**
     * That every agent reads the shipped pieces before the user's own.
     *
     * @return Option<string>
     */
    #[Override]
    final protected function landingLine(): Option
    {
        return new Some(__('instructions.shipped.subtitle'));
    }

    /**
     * The pieces the journal and its domains ship, each with what it is for and the way to its text.
     *
     * @return list<ReaderSectionData>
     */
    #[Override]
    final protected function landingSections(): array
    {
        $pieces = $this->composer->shippedPieces($this->current->actor());
        $lines = array_map(self::lineOf(...), $pieces);

        return [
            ReaderSectionData::from([
                'title' => __('instructions.shipped.title'),
                'lines' => $lines,
            ]),
        ];
    }

    /**
     * One piece: its name and what it is for, leading to its text.
     */
    private static function lineOf(Instruction $piece): ReaderLineData
    {
        $address = route('instructions.built-in', $piece->key);

        return ReaderLineData::linkingTo($piece->label(), $piece->firstSentence(), $address);
    }
}
