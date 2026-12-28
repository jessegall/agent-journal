<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request for one file of a message, whose signed address says that the sender may have it.
 */
#[Scoped]
final class FetchUploadRequest extends FormRequest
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
     * The file the address names.
     */
    public function uploadId(): string
    {
        return (string) $this->route('upload');
    }
}
