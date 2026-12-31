<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Engine\Files\FileSizeLimit;
use Domain\JournalLinks\Support\SharedId;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * A file of a message the other journal of a link is about to send.
 */
#[Scoped]
final class JournalLinkFileRequest extends FormRequest
{
    /**
     * What the file and its id may be.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', 'regex:'.SharedId::FORM],
            'file' => ['required', 'file', FileSizeLimit::MAX_RULE],
        ];
    }

    /**
     * Its id over there.
     */
    public function fileId(): string
    {
        return $this->validated('id');
    }

    /**
     * The file itself.
     */
    public function sentFile(): UploadedFile
    {
        return $this->validated('file');
    }
}
