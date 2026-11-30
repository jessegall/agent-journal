<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Page;

use App\Connections\Data\FileWindowData;
use App\Connections\Enums\FileWindowStatus;
use App\Connections\Layout\LayoutBodyData;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Native\NativePage;

/**
 * One file of the connected project: no project, no file open and a file that is not text say so, an offline machine
 * says so with a Retry that keeps the file's path, a Markdown file reads as a document, and every other file is its
 * lines in the part that waits, retries and takes comments.
 */
final readonly class FilesShow extends Page
{
    public function of(FileWindowData $file): DeclaredLayoutData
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
            $file->status === FileWindowStatus::Offline => $this->boxOf(LayoutPartData::build()
                ->asNotice()
                ->key('offline')
                ->style('retry')
                ->text("The project's machine is not connected, so {$file->name} cannot be read.")
                ->finish()),
            $file->status === FileWindowStatus::Ready && $file->markdown instanceof LayoutBodyData => $this->boxOf(
                LayoutPartData::build()
                    ->asBox()
                    ->key('body')
                    ->style('page-body')
                    ->children(LayoutPartData::build()->asBody()->key('markdown')->body($file->markdown)->finish())
                    ->finish(),
            ),
            default => NativePage::of('file', LayoutNativeData::build()
                ->component('connections/FileLinesPart')
                ->props($file)
                ->finish()),
        };
    }

    private function noticeOf(string $key, string $title, string|null $detail): DeclaredLayoutData
    {
        return $this->boxOf(LayoutPartData::build()
            ->asNotice()
            ->key($key)
            ->style('empty')
            ->title($title)
            ->detail($detail)
            ->finish());
    }

    private function boxOf(LayoutPartData $part): DeclaredLayoutData
    {
        return DeclaredLayoutData::build()
            ->root(LayoutPartData::build()->asBox()->key('file')->style('stack')->children($part)->finish())
            ->finish();
    }
}
