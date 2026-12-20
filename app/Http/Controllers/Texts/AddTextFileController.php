<?php

declare(strict_types=1);

namespace App\Http\Controllers\Texts;

use App\Engine\Texts\TextFileDisk;
use App\Http\Data\TextFileData;
use App\Http\Requests\AddTextFileRequest;

/**
 * Keeps a picture or file that was put in a text.
 */
final readonly class AddTextFileController
{
    public function __construct(private TextFileDisk $files) {}

    /**
     * The address the text names the file by.
     */
    public function __invoke(AddTextFileRequest $request): TextFileData
    {
        $file = $request->uploadedFile();
        $isImage = str_starts_with((string) $file->getMimeType(), 'image/');

        return TextFileData::from([
            'href' => $this->files->keep($request->text(), $file),
            'name' => $file->getClientOriginalName(),
            'isImage' => $isImage,
        ]);
    }
}
