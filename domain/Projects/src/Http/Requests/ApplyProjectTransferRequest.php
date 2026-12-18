<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Http\UploadedFile;

/**
 * The files a linked machine sends for a transfer: the digest of the list the owner looked at, the chosen paths one a
 * line, and an archive of those that still exist on the machine.
 */
final class ApplyProjectTransferRequest extends LinkedFolderRequest
{
    /**
     * The archive is left out when every chosen file was deleted.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'digest' => [
                'required',
                'string',
                'size:64',
            ],
            'paths' => [
                'required',
                'string',
            ],
            'files' => [
                'sometimes',
                'file',
            ],
            'copy' => [
                'sometimes',
                'boolean',
            ],
            'history' => [
                'sometimes',
                'file',
            ],
        ];
    }

    /**
     * The digest of the machine's list the owner looked at.
     */
    public function digest(): string
    {
        return $this->string('digest')->toString();
    }

    /**
     * Whether the files go into a separate copy instead of the project's own files.
     */
    public function isSeparateCopy(): bool
    {
        return $this->boolean('copy');
    }

    /**
     * The git bundle of the machine's history, when the owner agreed to send it.
     *
     * @return Option<UploadedFile>
     */
    public function history(): Option
    {
        return Option::fromValue($this->file('history'))->filter(
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        );
    }

    /**
     * The chosen paths.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        $text = $this->string('paths')->trim()->toString();
        $lines = explode("\n", $text);
        $paths = array_filter($lines);

        return array_values($paths);
    }

    /**
     * The archive of the chosen files that exist on the machine.
     *
     * @return Option<UploadedFile>
     */
    public function archive(): Option
    {
        return Option::fromValue($this->file('files'))->filter(
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        );
    }
}
