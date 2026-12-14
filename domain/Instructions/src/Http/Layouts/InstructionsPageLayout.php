<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DataResolver;
use App\Http\Data\InstructionPreviewData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\PublicationReviewData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Pages\Concerns\HasPublicationReview;
use App\Http\Publishing\PublicationReviewResolver;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Http\Resolvers\InstructionPreviewResolver;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Support\InstructionFormFactory;
use Inertia\OptionalProp;
use Override;

/**
 * Every piece of instructions users wrote, newest first: the list every instructions page shows.
 *
 * @extends ListPageLayout<UserInstruction>
 */
abstract class InstructionsPageLayout extends ListPageLayout
{
    use HasPublicationReview;

    /**
     * What each agent would get differently, read only when Review changes opens.
     */
    #[DataResolver(PublicationReviewResolver::class)]
    public OptionalProp|PublicationReviewData $review;

    /**
     * The name the Preview action opens its dialog by.
     */
    private const string PREVIEW_DIALOG = 'instructions.preview';

    /**
     * Exactly what an agent reads, read only when Preview opens or another agent is chosen.
     */
    #[DataResolver(InstructionPreviewResolver::class)]
    public OptionalProp|InstructionPreviewData $preview;

    #[Override]
    final protected function title(): string
    {
        return __('instructions.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(UserInstruction::query()->newestFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Book,
            'title' => __('instructions.empty_notice.title'),
            'text' => __('instructions.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('instructions.actions.label'), InstructionFormFactory::CREATE_DIALOG);
        $upload = PageActionData::dialog(__('instructions.actions.upload'), InstructionFormFactory::UPLOAD_DIALOG);
        $preview = PageActionData::dialog(__('instructions.actions.preview'), self::PREVIEW_DIALOG);

        return PageActionSetData::withOptions($primary, [$upload, $preview, $this->reviewAction()]);
    }

    #[Override]
    final protected function dialogs(): array
    {
        return [
            InstructionPreviewData::pageDialog(self::PREVIEW_DIALOG),
            $this->reviewDialog(),
        ];
    }

    #[Override]
    final protected function creationForms(): array
    {
        $address = ReaderActionAddress::withoutRecord(CreateUserInstructionCommand::class);

        return [
            InstructionFormFactory::create($address),
            InstructionFormFactory::upload(route('instructions.upload')),
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('instructions.index');
    }
}
