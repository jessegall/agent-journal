<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Layouts\ListPageLayout;
use Domain\Scripts\Models\Script;

/**
 * Every script, newest first: the list every script page shows.
 *
 * @extends ListPageLayout<Script>
 */
abstract class ScriptsPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'scripts/Index';
    }

    /**
     * The title of the scripts list.
     */
    final protected function title(): string
    {
        return 'Scripts';
    }

    final protected function query(): ListQuery
    {
        return new ListQuery(Script::query()->newestFirst());
    }

    /**
     * The notice shown while there are no scripts.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Command,
            'title' => 'No scripts yet',
            'text' => 'Scripts change how your agents behave. A script reacts to what an agent does and tells it what to do next.',
        ]);
    }

    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New script', 'scripts.create');

        return PageActionSetData::withPrimary($primary);
    }

    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::from([
                'name' => 'name',
                'label' => 'Name',
                'type' => CreationFieldType::Text,
                'placeholder' => 'What the script is called',
            ]),
            CreationFieldData::from([
                'name' => 'source',
                'label' => 'Script',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'What every agent runs',
            ]),
        ];

        $form = CreationFormData::of('scripts.create', 'New script', $fields, 'Create script', route('scripts.store'));

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('scripts.index');
    }
}
