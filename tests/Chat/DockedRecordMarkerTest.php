<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Records\RecordReference;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\DockedRecordMarker;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

#[WalkerTest]
final class DockedRecordMarkerTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_every_type_of_record_with_a_card_can_get_its_entry_in_the_chat(): void
    {
        $chatId = $this->dockChat();
        $inbox = $this->domain(InboxesApi::class)->findById($chatId)->get();
        $types = $this->app->make(RecordCardRegistry::class)->cardedTypes();

        $this->assertNotEmpty($types);

        foreach ($types as $type) {
            $record = RecordReference::fromText($type.':'.Str::lower((string) Str::ulid()));

            $this->seedAsCommand(fn () => $this->app->make(DockedRecordMarker::class)->mark($inbox, $record));

            $this->assertSame(1, ChatMark::query()->inInbox($chatId)->forRecord($record)->count(), $type);
        }
    }
}
