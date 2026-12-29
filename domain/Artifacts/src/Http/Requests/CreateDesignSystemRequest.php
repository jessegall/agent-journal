<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The zip and the title a design system is made with.
 */
#[Scoped]
final class CreateDesignSystemRequest extends DesignSystemZipRequest
{
    /**
     * The rules of the upload and the title.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'title' => ['required', 'string', 'max:200'],
            'asDefault' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Whether it is to be the default of the journal at once.
     */
    public function isDefault(): bool
    {
        return $this->boolean('asDefault');
    }

    /**
     * The title, in one line.
     */
    public function systemTitle(): string
    {
        return $this->string('title')->squish()->toString();
    }
}
