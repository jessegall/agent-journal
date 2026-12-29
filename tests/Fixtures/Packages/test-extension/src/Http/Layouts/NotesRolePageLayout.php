<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\TestExtension\Models\Note;
use Override;

/**
 * The pages of the roles of the notes, which are profiles drawn with the journal's form under words of their own.
 *
 * @extends ListPageLayout<Note>
 */
abstract class NotesRolePageLayout extends ListPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('test_extension.role.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('test_extension.title'), route('test-notes.index'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Note::newestFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Lines, __('test_extension.empty.title'), __('test_extension.empty.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        return PageActionSetData::from();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('test-notes.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('test_extension.way');
    }

    /**
     * The role takes the whole page.
     */
    #[Override]
    final protected function isListHidden(): bool
    {
        return true;
    }

    /**
     * The words of the form that name a role where the journal's name a profile.
     *
     * @return array<string, string>
     */
    protected function roleWords(): array
    {
        return [
            'new_profile.title' => __('test_extension.role.new'),
            'new_profile.name_needed' => __('test_extension.role.name_needed'),
            'profile_reader.type' => __('test_extension.role.one'),
        ];
    }
}
