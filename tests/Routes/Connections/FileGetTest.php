<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Data\FileWindowData;
use App\Connections\Enums\FileWindowStatus;
use App\Connections\Layout\LayoutBodyData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Pages\Connections\File as FilePageData;
use App\Http\Pages\Connections\FileBuilder as FilePageBuilder;
use App\Http\Pages\Connections\FilesShow;
use App\Http\Windows\FileWindow;
use App\Http\Windows\FileWindowBuilder;
use App\Web\Creation\PageFactory;
use App\Web\Creation\WindowFactory;
use Illuminate\Http\Request;
use Spatie\LaravelData\Optional;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the file window; a user the page is hidden from is refused.
 */
#[TestsRoute('GET', 'connections.file')]
final class FileGetTest extends GuardedRouteEntryTestCase
{
    public function test_with_no_project_connected_the_page_says_so(): void
    {
        $this->journal->owner();
        $factory = new PageFactory($this->app);
        $factory->register(FilePageData::class, FilePageBuilder::class);

        $root = $factory->create(FilePageData::class, Request::create('/connections/file?path=notes%2Fentry.md'))->root;

        $this->assertSame(['none'], array_map(fn (LayoutPartData $part) => $part->key, $root->children));
        $this->assertSame('empty', $root->children[0]->style);
    }

    public function test_a_markdown_file_is_a_document_and_a_code_file_is_its_lines_part(): void
    {
        $layout = $this->app->make(FilesShow::class);
        $markdown = $layout->of($this->file(FileWindowStatus::Ready, LayoutBodyData::fromMarkdown("# Notes\nText.")))->root;
        $code = $layout->of($this->file(FileWindowStatus::Pending, Optional::create()))->root;
        $offline = $layout->of($this->file(FileWindowStatus::Offline, Optional::create()))->root;

        $this->assertSame('markdown', $markdown->children[0]->children[0]->key);
        $this->assertSame('connections:connections/pages/connections/FileLinesPart', $code->children[0]->toArray()['native']['renderer']);
        $this->assertSame('retry', $offline->children[0]->style);
    }

    public function test_the_file_pane_preserves_its_selected_path_in_the_full_link(): void
    {
        $this->journal->owner();
        $factory = new WindowFactory($this->app);
        $factory->register(FileWindow::class, FileWindowBuilder::class);
        $pane = $factory->create(FileWindow::class, Request::create('/?path=notes%2Fentry.md'))->props;

        $this->assertSame('notes/entry.md', $pane->path);
        $this->assertSame(route('connections.file', ['path' => $pane->path], false), $pane->fullUrl);
        $this->assertSame([], $pane->lines);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }

    private function file(FileWindowStatus $status, LayoutBodyData|Optional $markdown): FileWindowData
    {
        return FileWindowData::from([
            'status' => $status,
            'name' => 'entry.md',
            'path' => 'notes/entry.md',
            'isMarkdown' => $markdown instanceof LayoutBodyData,
            'lines' => [],
            'cutLineNumbers' => [],
            'isTruncated' => false,
            'digest' => null,
            'size' => null,
            'commentTarget' => null,
            'threads' => [],
            'recipientId' => null,
            'recipientName' => null,
            'commentAddress' => null,
            'messageAddress' => null,
            'markdown' => $markdown,
        ]);
    }
}
