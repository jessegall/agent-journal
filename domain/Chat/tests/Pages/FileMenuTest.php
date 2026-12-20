<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Tests(FileMenu::class)]
final class FileMenuTest extends EngineTestCase
{
    public function test_a_file_offers_download_its_chat_move_to_shared_and_its_name(): void
    {
        Storage::fake('uploads');

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);

        $upload = $this->dispatch(
            new CreateUploadCommand(
                $chat->id,
                CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2)),
            ),
        );

        [$primary, $related, $copy] = $this->open($upload->id, $actor)->get()->toArray()['groups'];

        $expected = route('chats.uploads.show', [
            $chat->id,
            $upload->id,
        ]);

        $this->assertSame($expected, $primary['items'][0]['action']['page']['href']);

        $this->assertTrue($primary['items'][0]['action']['page']['isDownload']);
        $this->assertSame(route('chats.show', $chat->id), $primary['items'][1]['action']['page']['href']);

        $this->assertSame(route('chats.uploads.share', [
            $chat->id,
            $upload->id,
        ]), $related['items'][0]['action']['page']['href']);

        $this->assertSame('notes.txt', $copy['items'][0]['action']['text']);
    }

    public function test_delete_reads_the_whole_page_again_so_an_open_file_leaves_it(): void
    {
        Storage::fake('uploads');

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $data = CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2));
        $upload = $this->dispatch(new CreateUploadCommand($chat->id, $data));

        $groups = $this->open($upload->id, $actor)->get()->toArray()['groups'];
        $delete = array_last(array_last($groups)['items'])['action']['page'];

        $this->assertSame(route('chats.uploads.delete', [$chat->id, $upload->id]), $delete['href']);
        $this->assertSame([], $delete['only']);
    }

    public function test_a_file_whose_copy_is_gone_offers_no_download(): void
    {
        Storage::fake('uploads');

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);

        $upload = $this->dispatch(
            new CreateUploadCommand(
                $chat->id,
                CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2)),
            ),
        );

        Storage::disk('uploads')->delete(Storage::disk('uploads')->allFiles());

        $groups = $this->open($upload->id, $actor)->get()->toArray()['groups'];

        $downloads = array_filter(
            $groups[0]['items'],
            static fn (array $item): bool => $item['action']['page']['isDownload'],
        );

        $this->assertSame([], $downloads);
    }

    public function test_a_file_in_a_hidden_or_foreign_chat_gives_its_menu(): void
    {
        $member = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$member]);

        $upload = $this->dispatch(
            new CreateUploadCommand(
                $chat->id,
                CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2)),
            ),
        );

        $this->assertTrue($this->open($upload->id, $this->newActor())->isDefined());

        $this->dispatch(new HideInboxCommand($chat->id));

        $this->assertTrue($this->open($upload->id, $member)->isDefined());
    }

    /**
     * The menu of the file, as the actor opens it.
     *
     * @param  string  $uploadId
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $uploadId, Actor $actor): Option
    {
        $request = new MenuRequest(FileMenu::KEY, $uploadId, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
