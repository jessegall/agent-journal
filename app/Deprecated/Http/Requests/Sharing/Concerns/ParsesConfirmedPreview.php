<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing\Concerns;

/**
 * The saved preview the owner confirms, by its id and digest.
 *
 * @deprecated
 */
trait ParsesConfirmedPreview
{
    /**
     * @return array<string, list<string>>
     */
    protected function confirmedPreviewRules(): array
    {
        return [
            'previewId' => [
                'required',
                'string',
                'ulid',
            ],
            'previewDigest' => [
                'required',
                'string',
                'size:64',
            ],
        ];
    }

    public function previewId(): string
    {
        return $this->string('previewId')->toString();
    }

    public function previewDigest(): string
    {
        return $this->string('previewDigest')->toString();
    }
}
