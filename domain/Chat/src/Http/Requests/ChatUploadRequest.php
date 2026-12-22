<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request about one file given in a chat, named by the chat and the upload.
 */
#[Scoped]
final class ChatUploadRequest extends FormRequest
{
    /**
     * No input beyond the address.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The id of the chat the file was given in.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }

    /**
     * The id of the upload.
     */
    public function uploadId(): string
    {
        return (string) $this->route('upload');
    }
}
