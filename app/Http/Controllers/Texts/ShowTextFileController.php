<?php

declare(strict_types=1);

namespace App\Http\Controllers\Texts;

use App\Engine\Texts\TextFileDisk;
use App\Engine\Utils\ShownFileHeaderBuilder;
use App\Http\Requests\TextFileShowRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sends a picture of a text to show it, and any other file of it to save it.
 */
final readonly class ShowTextFileController
{
    public function __construct(private TextFileDisk $files) {}

    /**
     * The file; not found when the text does not have it.
     */
    public function __invoke(TextFileShowRequest $request): StreamedResponse
    {
        $path = $this->files->pathOf($request->text(), $request->folder(), $request->name());
        $disk = $this->files->disk();

        if (! $disk->fileExists($path)) {
            throw new NotFoundHttpException();
        }

        $mimeType = (string) $disk->mimeType($path);

        if (! str_starts_with($mimeType, 'image/')) {
            return $disk->download($path);
        }

        return $disk->response($path, $request->name(), ShownFileHeaderBuilder::of($mimeType));
    }
}
