<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Models\Skill;
use Override;

/**
 * Every skill, newest number first: the list every skill page shows.
 *
 * @extends ListPageLayout<Skill>
 */
abstract class SkillsPageLayout extends ListPageLayout
{
    #[Override]
    final protected function title(): string
    {
        return __('skills.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Skill::query()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Book,
            'title' => __('skills.empty_notice.title'),
            'text' => __('skills.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('skills.actions.label'), 'skills.create');

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('name', __('skills.creation_forms.label.name'), __('skills.creation_forms.placeholder.what_the_skill')),
            CreationFieldData::text('description', __('skills.creation_forms.label.description'), __('skills.creation_forms.placeholder.when_an_agent')),
            CreationFieldData::multiline('body', __('skills.creation_forms.label.skill'), __('skills.creation_forms.placeholder.what_the_agent')),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateSkillCommand::class);
        $form = CreationFormData::of('skills.create', __('skills.creation_forms.title'), $fields, __('skills.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('skills.index');
    }
}
