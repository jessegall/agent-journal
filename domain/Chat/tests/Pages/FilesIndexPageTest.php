<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Http\Menus\Actions\StoredChoiceMenuActionData;
use App\Http\Menus\PageMenu;
use Domain\Chat\Http\Pages\FilesIndexPage;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(FilesIndexPage::class)]
final class FilesIndexPageTest extends EngineTestCase
{
    public function test_the_files_of_the_viewers_chats_show_newest_first_with_where_they_lie(): void
    {
        Storage::fake('uploads');

        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);
        $stranger = $this->newActor();
        $elsewhere = $inboxes->create(label: 'Other', members: [$stranger]);

        $notes = $this->dispatch(
            new CreateUploadCommand(
                $chat->id,
                CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2)),
            ),
        );

        $this->dispatch(new UpdateUploadCommand($chat->id, $notes->id));

        $this->travel(1)->minutes();

        $plan = $this->dispatch(
            new CreateUploadCommand(
                $chat->id,
                CreateUploadData::new(UploadedFile::fake()->create('plan.pdf', 3)),
            ),
        );

        $secret = UploadedFile::fake()->create('secret.txt', 1);

        $this->asActor(
            $stranger,
            fn () => $this->dispatch(new CreateUploadCommand($elsewhere->id, CreateUploadData::new($secret))),
        );

        $this->get(route('files.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('files/Index')
            ->where('frame.title', 'Files')
            ->where('selectedKey', null)
            ->has('results.items', 2)
            ->has('results.sections', 0)
            ->where('results.items.0.section', null)
            ->where('results.items.0.label', 'plan.pdf')
            ->where('results.items.0.href', route('files.show', $plan->id))
            ->where('results.items.0.thumbnail.type', 'pdf')
            ->where('results.items.0.contextMenu.mark', 'chat.file/'.$plan->id)
            ->where('results.items.1.label', 'notes.txt')
            ->where('results.items.1.thumbnail.type', 'text'));
    }

    public function test_a_filter_shows_only_the_files_of_its_type(): void
    {
        Storage::fake('uploads');

        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $files = [
            UploadedFile::fake()->create('screen.png', 12, 'image/png'),
            UploadedFile::fake()->createWithContent('notes.md', 'Notes'),
            UploadedFile::fake()->createWithContent('page.php', '<?php'),
            UploadedFile::fake()->create('site.zip', 1, 'application/zip'),
        ];

        foreach ($files as $file) {
            $this->dispatch(new CreateUploadCommand($chat->id, CreateUploadData::new($file)));
        }

        $shown = [
            'images' => 'screen.png',
            'documents' => 'notes.md',
            'code' => 'page.php',
            'other' => 'site.zip',
        ];

        foreach ($shown as $filter => $name) {
            $this->get(route('files.index', ['filter' => $filter]))->assertInertia(fn (AssertableInertia $page) => $page
                ->has('filters.choices', 5)
                ->has('results.items', 1)
                ->where('results.items.0.label', $name)
                ->etc());
        }
    }

    public function test_the_second_page_and_a_search_are_read_from_the_database(): void
    {
        Storage::fake('uploads');

        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        for ($number = 1; $number <= 51; $number++) {
            $createUploadData = CreateUploadData::new(UploadedFile::fake()->create("notes-{$number}.txt", 1));

            $this->dispatch(
                new CreateUploadCommand(
                    $chat->id,
                    $createUploadData,
                ),
            );
        }

        $this->get(route('files.index', ['page' => 2]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.total', 51)
            ->etc());

        $this->get(route('files.index', ['search' => 'notes-17']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.label', 'notes-17.txt')
            ->etc());

        $this->get(route('files.index', ['search' => 'nothing']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->etc());
    }

    public function test_the_page_menu_offers_the_grid_and_the_list(): void
    {
        $this->actor();

        $this->get(route('files.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.menu.key', PageMenu::KEY)
            ->where('frame.menu.groups.0.items.0.label', __('chat.files.grid_view'))
            ->where('frame.menu.groups.0.items.0.action.type', StoredChoiceMenuActionData::TYPENAME)
            ->where('frame.menu.groups.0.items.0.action.choice', 'grid')
            ->where('frame.menu.groups.0.items.1.label', __('chat.files.list_view'))
            ->where('frame.menu.groups.0.items.1.action.choice', 'list'));
    }
}
