<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Records\RecordReference;
use Domain\Chat\Http\Resolvers\ChatDockDataResolver;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Chat\Support\DocksTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatDockDataResolver::class)]
final class ChatDockDataResolverOfDomainsTest extends EngineTestCase
{
    use DocksTasks;
    use SeedsDockItems;

    public function test_when_the_domain_is_back_its_cards_show_again_the_newest_six(): void
    {
        $chatId = $this->dockChat();
        $records = [];

        foreach (range(1, 6) as $ignored) {
            $memory = $this->dispatch(
                new CreateMemoryCommand(CreateMemoryData::new(text: 'Run the tests.', weight: 5)),
            );

            $records[] = RecordReference::to(Memory::class, $memory->id)->toText();
        }

        $this->pinnedCardsIn($chatId, $records);

        $this->travel(1)->seconds();

        $taskRecord = $this->taskRecord();

        $this->pinnedCardsIn($chatId, [$taskRecord]);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->count('dock.items', 6)
            ->where(
                'dock.items.5.card.href',
                static fn (string $href): bool => str_starts_with($href, url("/chats/{$chatId}/tasks/")),
            ));
    }

    /**
     * Pinned cards of the records in the chat, as they were stored while their domain was on, by their count.
     *
     * @param  string  $chatId
     * @param  list<string>  $records
     * @return int
     */
    #[WritesRecords('cards stored while their domain was on, which no command docks once it is off')]
    private function pinnedCardsIn(string $chatId, array $records): int
    {
        foreach ($records as $record) {
            DB::table('chat_dock_items')->insert([
                'id' => (string) Str::ulid(),
                'inbox_id' => $chatId,
                'record' => $record,
                'is_pinned' => true,
                'is_waiting' => false,
                'shown_at' => now(),
                'version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return count($records);
    }
}
