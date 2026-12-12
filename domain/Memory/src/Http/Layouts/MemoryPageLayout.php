<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Layouts\ListPageLayout;
use Domain\Memory\Models\Memory;

/**
 * Every memory, newest number first: the list every memory page shows.
 *
 * @extends ListPageLayout<Memory>
 */
abstract class MemoryPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'memories/Index';
    }

    /**
     * The heading of the memories page.
     */
    final protected function title(): string
    {
        return 'Memories';
    }

    final protected function query(): ListQuery
    {
        return new ListQuery(Memory::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no memories.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Bulb,
            'title' => 'No memories yet',
            'text' => 'A memory is something an agent must not forget, however long its conversation gets.',
        ]);
    }

    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New memory', 'memories.create');

        return PageActionSetData::withPrimary($primary);
    }

    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::from([
                'name' => 'text',
                'label' => 'Memory',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'What to keep in mind',
            ]),
        ];

        $form = CreationFormData::of('memories.create', 'New memory', $fields, 'Create memory', route('memories.store'));

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('memories.index');
    }
}
