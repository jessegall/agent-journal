<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Skills\Models\Skill;

/**
 * Every skill, newest number first: the list every skill page shows.
 *
 * @extends ListPageLayout<Skill>
 */
abstract class SkillsPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'skills/Index';
    }

    /**
     * The heading of the skills page.
     */
    final protected function title(): string
    {
        return 'Skills';
    }

    final protected function query(): ListQuery
    {
        return new ListQuery(Skill::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no skills.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Book,
            'title' => 'No skills yet',
            'text' => 'A skill tells an agent how to do one kind of work.',
        ]);
    }

    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New skill', 'skills.create');

        return PageActionSetData::withPrimary($primary);
    }

    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::from([
                'name' => 'name',
                'label' => 'Name',
                'type' => CreationFieldType::Text,
                'placeholder' => 'What the skill is called',
            ]),
            CreationFieldData::from([
                'name' => 'description',
                'label' => 'Description',
                'type' => CreationFieldType::Text,
                'placeholder' => 'When an agent should read it',
            ]),
            CreationFieldData::from([
                'name' => 'body',
                'label' => 'Skill',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'What the agent does',
            ]),
        ];

        $form = CreationFormData::of('skills.create', 'New skill', $fields, 'Create skill', route('skills.store'));

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('skills.index');
    }
}
