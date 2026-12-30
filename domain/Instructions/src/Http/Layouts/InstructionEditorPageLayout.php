<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Layouts;

use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Events\PublicationStandingEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Dto\EditorCommandSet;
use App\Http\Layouts\RecordEditorPageLayout;
use App\Http\Publishing\Contracts\PublicationReviewReader;
use App\Http\Publishing\PublicationReviewDialog;
use App\Http\Requests\WrittenTextRequest;
use Domain\Instructions\Commands\PublishUserInstruction\PublishUserInstructionCommand;
use Domain\Instructions\Commands\RestoreUserInstruction\RestoreUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\UserInstructionActionsData;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Events\UserInstructionEvent;
use Domain\Instructions\Http\Requests\InstructionRequest;
use Domain\Instructions\Models\UserInstruction;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The full page an instruction is read and written on. Agents keep the text they have until it is published to them.
 */
#[Dialog(PublicationReviewDialog::class)]
abstract class InstructionEditorPageLayout extends RecordEditorPageLayout
{
    #[Hidden, FromContainer(InstructionRequest::class)]
    public InstructionRequest $request;

    #[Hidden, FromContainer(PublicationReviewReader::class)]
    public PublicationReviewReader $publications;

    #[Hidden, FromContainer(InstructionComposer::class)]
    public InstructionComposer $composer;

    #[Override]
    final protected function placeholders(): array
    {
        return $this->composer->placeholderDescriptions();
    }

    #[Override]
    final protected function textRequest(): WrittenTextRequest
    {
        return $this->request;
    }

    #[Override]
    final protected function commands(): EditorCommandSet
    {
        return new EditorCommandSet(
            UpdateUserInstructionCommand::class,
            PublishUserInstructionCommand::class,
            RestoreUserInstructionCommand::class,
        );
    }

    #[Override]
    final protected function pendingAction(): Option
    {
        $instruction = $this->request->record();

        if ($instruction->status->is(InstructionStatus::Proposed)) {
            return new Some(UserInstructionActionsData::approveAction($instruction));
        }

        return $this->publications->pendingAction(DialogReferenceData::to(PublicationReviewDialog::class));
    }

    #[Override]
    final protected function changedText(): Option
    {
        return Option::fromValue($this->request->record()->changedInstruction)
            ->map(static fn (UserInstruction $changed): string => $changed->writtenBody());
    }

    #[Override]
    final protected function textRecords(): array
    {
        $changed = Option::fromValue($this->request->record()->changedInstruction)->map(RecordReference::of(...));

        return [...parent::textRecords(), ...$changed];
    }

    #[Override]
    final protected function isLocked(): bool
    {
        return $this->request->record()->status->is(InstructionStatus::Refused);
    }

    #[Override]
    final protected function routeName(): string
    {
        return 'instructions';
    }

    #[Override]
    final protected function listTitle(): string
    {
        return __('instructions.title');
    }

    #[Override]
    final protected function panelLayout(): string
    {
        return InstructionPanelPageLayout::class;
    }

    #[Override]
    final protected function routeValues(): array
    {
        return ['instruction' => $this->request->recordId()];
    }

    #[Override]
    final protected function reloadSignals(): array
    {
        return [UserInstructionEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actionReloadSignals(): array
    {
        return [PublicationStandingEvent::class];
    }
}
