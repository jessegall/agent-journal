<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\Data\FileWindowData;
use App\Connections\Enums\FileWindowStatus;
use App\Connections\Layout\LayoutBodyData;
use App\Http\Components\Body\LayoutBody;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Native\NativePage;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Pages\Connections\Partials\FileLinesPart;
use App\Http\Pages\Page;

/**
 * One file of the connected project: no project, no file open and a file that is not text say so, an offline machine
 * says so with a Retry that keeps the file's path, a Markdown file reads as a document, and every other file is its
 * lines in the part that waits, retries and takes comments.
 */
final readonly class FilesShow extends Page
{
    public function of(FileWindowData $file): LayoutTree
    {
        return match (true) {
            $file->status === FileWindowStatus::None => $this->noticeOf('none', 'No project is connected', null),
            $file->status === FileWindowStatus::Empty => $this->noticeOf(
                'empty',
                'No file is open',
                'Open a file from Project to read it here.',
            ),
            $file->status === FileWindowStatus::Binary => $this->noticeOf(
                'binary',
                "{$file->name} is not a text file",
                'Only text files can be shown here.',
            ),
            $file->status === FileWindowStatus::Offline => $this->boxOf(LayoutNotice::build()
                ->key('offline')
                ->style(NoticeStyle::Retry)
                ->title("The project's machine is not connected, so {$file->name} cannot be read.")
                ->finish()),
            $file->status === FileWindowStatus::Ready && $file->markdown instanceof LayoutBodyData => $this->boxOf(
                LayoutBox::build()
                    ->key('body')
                    ->style(BoxStyle::PageBody)
                    ->children(LayoutBody::from(['key' => 'markdown', 'body' => $file->markdown]))
                    ->finish(),
            ),
            default => NativePage::of('file', FileLinesPart::from(['key' => 'file-lines-part', 'props' => $file])),
        };
    }

    private function noticeOf(string $key, string $title, string|null $detail): LayoutTree
    {
        return $this->boxOf(LayoutNotice::build()
            ->key($key)
            ->style(NoticeStyle::Empty)
            ->title($title)
            ->detail($detail)
            ->finish());
    }

    private function boxOf(Component $part): LayoutTree
    {
        return LayoutTree::build()
            ->root(LayoutBox::build()->key('file')->style(BoxStyle::Stack)->children($part)->finish())
            ->finish();
    }
}
