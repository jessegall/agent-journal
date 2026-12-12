<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\FilesIndexPage;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\InboxesStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

#[Tests(FilesIndexPage::class)]
final class FilesIndexPageTest extends EngineTestCase
{
    public function test_the_files_of_the_viewers_chats_show_newest_first_with_where_they_lie(): void
    {
        Storage::fake('uploads');
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$viewer]);
        $stranger = $this->newActor();
        $elsewhere = $inboxes->create(CreateInboxData::from(['label' => 'Other']), [$stranger]);
        $notes = $this->dispatch(new CreateUploadCommand($viewer->getKey(), $chat->id, CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)])));
        $this->dispatch(new UpdateUploadCommand($viewer->getKey(), $chat->id, $notes->id));
        $this->travel(1)->minutes();
        $plan = $this->dispatch(new CreateUploadCommand($viewer->getKey(), $chat->id, CreateUploadData::from(['file' => UploadedFile::fake()->create('plan.pdf', 3)])));
        $inboxes->createUpload($stranger, $elsewhere->id, CreateUploadData::from(['file' => UploadedFile::fake()->create('secret.txt', 1)]));

        $this->get(route('files.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('files/Index')
            ->where('frame.title', 'Files')
            ->has('results.items', 2)
            ->where('results.items.0.label', 'plan.pdf')
            ->where('results.items.0.href', route('chats.uploads.show', [$chat->id, $plan->id]))
            ->where('results.items.0.shareHref', route('chats.uploads.share', [$chat->id, $plan->id]))
            ->where('results.items.1.label', 'notes.txt')
            ->where('results.items.1.shareHref', null));
    }
}
