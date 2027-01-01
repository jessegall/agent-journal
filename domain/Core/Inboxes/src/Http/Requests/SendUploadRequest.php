<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * A file an agent sends to the signed address it was given.
 */
#[Scoped]
final class SendUploadRequest extends FormRequest
{
    /**
     * The most kilobytes of the file.
     */
    private const int KILOBYTES_LIMIT = 10_240;

    /**
     * One file of at most 10 MB.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:'.self::KILOBYTES_LIMIT]];
    }

    /**
     * The inbox the address names.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }

    /**
     * The actor the address was given to.
     */
    public function actorId(): string
    {
        return (string) $this->route('actor');
    }

    /**
     * What the address was made with so it works once.
     */
    public function once(): string
    {
        return (string) $this->query('once');
    }

    /**
     * The file sent.
     */
    public function sentFile(): UploadedFile
    {
        $file = $this->file('file');

        assert($file instanceof UploadedFile);

        return $file;
    }
}
