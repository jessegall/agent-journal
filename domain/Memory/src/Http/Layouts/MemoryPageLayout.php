<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Models\Memory;

/**
 * Every memory, newest number first: the list every memory page shows.
 *
 * @extends ListPageLayout<Memory>
 */
abstract class MemoryPageLayout extends ListPageLayout
{
    /**
     * The weight a memory made on the page starts with.
     */
    private const int NEW_MEMORY_WEIGHT = 5;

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
            CreationFieldData::multiline('text', 'Memory', 'What to keep in mind'),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateMemoryCommand::class, ['weight' => self::NEW_MEMORY_WEIGHT]);
        $form = CreationFormData::of('memories.create', 'New memory', $fields, 'Create memory', $address);

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('memories.index');
    }
}
