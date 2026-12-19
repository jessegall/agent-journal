<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\FilePreviewData;
use Domain\Chat\Http\Requests\UploadRequest;
use Override;

/**
 * The preview of the file the address names: its text, the address its image or PDF loads from, or why it shows none.
 *
 * @implements PageResolver<FilePreviewData>
 */
final readonly class FilePreviewDataResolver implements PageResolver
{
    public function __construct(private UploadRequest $request) {}

    /**
     * The file's preview.
     */
    #[Override]
    public function resolve(): FilePreviewData
    {
        $upload = $this->request->record();
        $contentHref = route('files.content', $upload->id);
        $file = $this->request->previewableUpload();

        return FilePreviewData::of($file, $contentHref);
    }
}
