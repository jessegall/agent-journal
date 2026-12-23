<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Models;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[Tests(DockItem::class)]
final class DockItemTest extends EngineTestCase
{
    use PrunesRecords;
    use SeedsDockItems;

    /**
     * The migration that closes the open cards of commands that are gone.
     */
    private const string CLOSES_DEAD_CARDS =
        'domain/Chat/database/migrations/2027_01_08_200000_close_the_dock_cards_of_processes_that_are_gone.php';

    public function test_a_process_stays_docked_when_its_record_type_changes_on_upgrade(): void
    {
        $chatId = $this->dockChat();
        $processId = $this->commandIn($chatId, 'upgraded-process');
        $dock = new CreateDockItemCommand($chatId, CreateDockItemData::new("process:{$processId}"));
        $card = $this->dispatch($dock);

        $path = base_path('domain/Chat/database/migrations/2027_01_08_160100_rename_docked_process_references.php');
        $migration = require $path;
        $migration->down();
        $migration->up();

        $this->assertSame("process:{$processId}", DockItem::query()->findOrFail($card->id)->record);
    }

    public function test_only_the_command_cards_closed_last_stay_beside_open_cards_and_cards_of_records(): void
    {
        $chatId = $this->dockChat();
        $task = $this->dockTask($chatId);

        $this->close($chatId, $task->id);

        $cardIds = array_map(fn (int $number): string => $this->dockCommand($chatId, "call-{$number}"), range(1, 4));

        foreach ([$cardIds[1], $cardIds[2], $cardIds[0]] as $cardId) {
            $this->travel(1)->seconds();

            $this->close($chatId, $cardId);
        }

        $this->pruneKeeping(DockItem::KEPT, 1);

        $this->assertEqualsCanonicalizing(
            [$task->id, $cardIds[0], $cardIds[3]],
            DockItem::query()->pluck('id')->all(),
        );
    }

    #[WritesRecords('a command deleted without a word, as they were before the pruner named them')]
    public function test_an_upgrade_closes_the_cards_of_commands_that_are_gone_alone(): void
    {
        $chatId = $this->dockChat();
        $task = $this->dockTask($chatId);
        $goneId = $this->dockCommand($chatId, 'gone');
        $keptId = $this->dockCommand($chatId, 'kept');
        $goneRecord = DockItem::query()->findOrFail($goneId)->record;

        DB::table('processes')->where('id', RecordReference::fromText($goneRecord)->id)->delete();

        $migration = require base_path(self::CLOSES_DEAD_CARDS);
        $migration->up();

        $openIds = DockItem::query()->openIn($chatId)->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$task->id, $keptId], $openIds);
    }

    /**
     * Docks a new command in the chat, and gives the id of its card.
     */
    private function dockCommand(string $chatId, string $toolCallId): string
    {
        $record = RecordReference::to(Process::class, $this->commandIn($chatId, $toolCallId));

        return $this->dispatch(new CreateDockItemCommand($chatId, CreateDockItemData::new($record->toText())))->id;
    }

    /**
     * Closes the card as a user does.
     */
    private function close(string $chatId, string $cardId): void
    {
        $this->dispatch(new UndockItemCommand($chatId, $cardId, UndockItemData::new(DockItemCloser::User, 1)));
    }
}
