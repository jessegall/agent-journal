<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\Http\Resolvers\WaitingCountResolver;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every note, the newest first. The list page of the journal draws it, with one small Vue file of the package above it.
 *
 * @extends ListPageLayout<Note>
 */
#[TypeScript]
#[Route('/test-notes', 'test-notes.index')]
final class NotesIndexPage extends ListPageLayout
{
    /**
     * How many records of every domain wait for the viewer.
     */
    #[DataResolver(WaitingCountResolver::class)]
    public LiveProp|int $waitingCount;

    #[Override]
    public function title(): string
    {
        return __('test_extension.title');
    }

    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(Note::query()->latest('id'));
    }

    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Lines, __('test_extension.empty.title'), __('test_extension.empty.text'));
    }

    #[Override]
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::withPrimary(
            PageActionData::dialog(__('test_extension.new'), DialogReferenceData::to(CreateTestNoteCommand::class)),
        );
    }

    #[Override]
    protected function creationForms(): array
    {
        $title = CreationFieldData::text('title', __('test_extension.field'), __('test_extension.field'));

        return [
            CreationFormData::forCommand(
                CreateTestNoteCommand::class,
                __('test_extension.new'),
                [$title],
                __('test_extension.create'),
            ),
        ];
    }

    #[Override]
    protected function topComponent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'components/NewestNote'));
    }

    #[Override]
    protected function listHref(): string
    {
        return route('test-notes.index');
    }

    #[Override]
    protected function wayLine(): string
    {
        return __('test_extension.way');
    }
}
