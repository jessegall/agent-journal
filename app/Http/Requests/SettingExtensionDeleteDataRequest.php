<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The dialog's answer to deleting kept data: whether a backup is made first, and the password.
 */
#[Scoped]
final class SettingExtensionDeleteDataRequest extends PasswordConfirmationRequest
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'backup' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Whether a backup is made first; on unless switched off.
     */
    public function backsUp(): bool
    {
        return $this->boolean('backup', true);
    }
}
