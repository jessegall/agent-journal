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
    /**
     * The page's Inertia component.
     */
    #[Override]
    final public function component(): string
    {
        return 'skills/Index';
    }

    /**
     * The heading of the skills page.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Skills';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Skill::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no skills.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Book,
            'title' => 'No skills yet',
            'text' => 'A skill tells an agent how to do one kind of work.',
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New skill', 'skills.create');

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('name', 'Name', 'What the skill is called'),
            CreationFieldData::text('description', 'Description', 'When an agent should read it'),
            CreationFieldData::multiline('body', 'Skill', 'What the agent does'),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateSkillCommand::class);
        $form = CreationFormData::of('skills.create', 'New skill', $fields, 'Create skill', $address);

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
