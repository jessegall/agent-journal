<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Profiles\Models\Profile;

/**
 * Every profile, newest number first: the list every profile page shows.
 *
 * @extends ListPageLayout<Profile>
 */
abstract class ProfilesPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'profiles/Index';
    }

    /**
     * The heading of the profiles page.
     */
    final protected function title(): string
    {
        return 'Profiles';
    }

    final protected function query(): ListQuery
    {
        return new ListQuery(Profile::query()->mainAgentFirst()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no profiles.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Profiles,
            'title' => 'No profiles yet',
            'text' => 'A profile names the program, the model and the brief an agent starts with.',
        ]);
    }

    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New profile', 'profiles.create');

        return PageActionSetData::withPrimary($primary);
    }

    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::from([
                'name' => 'name',
                'label' => 'Name',
                'type' => CreationFieldType::Text,
                'placeholder' => 'What the profile is called',
            ]),
            CreationFieldData::from([
                'name' => 'program',
                'label' => 'Program',
                'type' => CreationFieldType::Text,
                'placeholder' => 'claude or codex',
                'value' => 'claude',
            ]),
            CreationFieldData::from([
                'name' => 'model',
                'label' => 'Model',
                'type' => CreationFieldType::Text,
                'placeholder' => 'The model it runs on',
                'value' => 'sonnet',
            ]),
            CreationFieldData::from([
                'name' => 'brief',
                'label' => 'Brief',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'What an agent of this profile does',
            ]),
        ];

        $form = CreationFormData::of('profiles.create', 'New profile', $fields, 'Create profile', route('profiles.store'));

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('profiles.index');
    }
}
