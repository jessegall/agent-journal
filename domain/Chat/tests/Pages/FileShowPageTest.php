<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Http\Pages\FileShowPage;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FileShowPage::class)]
final class FileShowPageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_markdown_file_shows_beside_the_grid_with_its_facts_its_actions_and_its_page(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();
        $notes = $this->upload($chat, UploadedFile::fake()->createWithContent('notes.md', "# Notes\n\nHello"));
        $download = route('chats.uploads.show', [$chat->id, $notes->id]);

        $this->get(route('files.show', $notes->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('files/Index')
            ->where('selectedKey', $notes->id)
            ->where('detail.component.path', 'components/reader/FileReader')
            ->where('results.items.0.key', $notes->id)
            ->where('reader.title', 'notes.md')
            ->where('reader.icon', 'file')
            ->where('reader.meta', __('chat.file_preview.type.markdown'))
            ->where('reader.fields.2.isTime', true)
            ->where('reader.fields.3.value', 'Talk')
            ->where('reader.menu.groups.0.items.0.action.page.href', $download)
            ->where('reader.menu.groups.0.items.1.action.page.href', route('chats.show', $chat->id))
            ->missing('preview')
            ->loadDeferredProps(fn (AssertableInertia $deferred) => $deferred
                ->where('preview.type', 'markdown')
                ->where('preview.html', SafeMarkdown::htmlOf("# Notes\n\nHello"))));
    }

    public function test_an_image_loads_from_its_address_shown_inline_and_running_nothing(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();
        $screen = $this->upload($chat, UploadedFile::fake()->create('screen.png', 12, 'image/png'));
        $content = route('files.content', $screen->id);

        $this->get(route('files.show', $screen->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.thumbnail.type', 'image')
            ->where('results.items.0.thumbnail.contentHref', $content)
            ->loadDeferredProps(fn (AssertableInertia $deferred) => $deferred
                ->where('preview.type', 'image')
                ->where('preview.contentHref', $content)));

        $shown = $this->get($content)->assertOk()->assertHeader('Content-Type', 'image/png');
        $policy = (string) $shown->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('sandbox', $policy);
    }

    public function test_a_file_without_a_preview_says_so_and_leaves_its_download_to_the_header(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();
        $site = $this->upload($chat, UploadedFile::fake()->create('site.zip', 4, 'application/zip'));

        $this->get(route('files.show', $site->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.groups.0.items.0.action.page.href', route('chats.uploads.show', [
                $chat->id,
                $site->id,
            ]))
            ->loadDeferredProps(fn (AssertableInertia $deferred) => $deferred
                ->where('preview.type', 'none')
                ->where('preview.notice.title', __('chat.file_preview.notice.none_title'))
                ->missing('preview.download')));
    }

    public function test_a_text_file_larger_than_the_journal_reads_is_too_large_to_preview(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();
        $log = $this->upload($chat, UploadedFile::fake()->create('queue.log', 200, 'text/plain'));

        $this->get(route('files.show', $log->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.thumbnail.type', 'text')
            ->loadDeferredProps(fn (AssertableInertia $deferred) => $deferred
                ->where('preview.type', 'too-large')
                ->where('preview.text', null)
                ->where('preview.notice.title', __('chat.file_preview.notice.too_large_title'))));
    }

    public function test_a_file_whose_copy_is_gone_says_so_and_offers_no_download(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();
        $notes = $this->upload($chat, UploadedFile::fake()->createWithContent('notes.txt', 'Hello'));

        Storage::disk('uploads')->delete(Storage::disk('uploads')->allFiles());

        $this->get(route('files.show', $notes->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reader.menu.groups.0.items', 1)
            ->where('reader.menu.groups.0.items.0.action.page.href', route('chats.show', $chat->id))
            ->loadDeferredProps(fn (AssertableInertia $deferred) => $deferred
                ->where('preview.type', 'missing')
                ->missing('preview.download')
                ->where('preview.notice.title', __('chat.file_preview.notice.missing_title'))));
    }

    public function test_delete_confirms_first_and_removes_the_file_from_the_list(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();
        $notes = $this->upload($chat, UploadedFile::fake()->createWithContent('notes.md', 'Hello'));
        $delete = ReaderActionAddress::of(DeleteUploadCommand::class, $notes->id, [
            'inbox' => $chat->id,
            'upload' => $notes->id,
            'notice' => __('chat.file_actions.deleted'),
        ]);
        $menu = $this->get(route('files.show', $notes->id))->inertiaProps('reader.menu.groups');

        $deleteItem = array_find(
            array_merge(...array_column($menu, 'items')),
            static fn (array $item): bool => ($item['action']['page']['href'] ?? null) === $delete,
        );

        $this->assertSame(__('chat.file_actions.delete_confirm'), $deleteItem['action']['page']['confirm']);

        $this->from(route('files.show', $notes->id))->post($delete)->assertRedirect(route('files.index'));

        $this->get(route('files.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
    }

    public function test_a_file_of_a_chat_the_viewer_is_not_in_is_not_found(): void
    {
        Storage::fake('uploads');

        $this->actor();

        $stranger = $this->newActor();
        $elsewhere = $this->openInbox('Other', [$stranger]);
        $shared = UploadedFile::fake()->create('shared.txt', 1);

        $upload = $this->asActor(
            $stranger,
            fn () => $this->dispatch(new CreateUploadCommand($elsewhere->id, CreateUploadData::new($shared))),
        );

        $this->withExceptionHandling()->get(route('files.show', $upload->id))->assertNotFound();
        $this->get(route('files.content', $upload->id))->assertNotFound();
    }

    /**
     * A chat named Talk with the signed-in viewer in it.
     */
    private function chat(): InboxContract
    {
        $viewer = $this->actor();

        return $this->openInbox('Talk', [$viewer]);
    }

    /**
     * The file given in the chat.
     */
    private function upload(InboxContract $chat, UploadedFile $file): UploadContract
    {
        $data = CreateUploadData::new($file);

        return $this->dispatch(new CreateUploadCommand($chat->id, $data));
    }
}
