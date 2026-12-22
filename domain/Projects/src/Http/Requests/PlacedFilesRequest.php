<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A linked machine saying a transfer's files arrived, with the files it left alone, one per line.
 */
#[Scoped]
final class PlacedFilesRequest extends LinkedFolderRequest
{
    /**
     * The files the machine left alone because they changed there since the preview.
     *
     * @return list<string>
     */
    public function leftPaths(): array
    {
        return $this->string('left')->explode("\n")->filter()->values()->all();
    }
}
