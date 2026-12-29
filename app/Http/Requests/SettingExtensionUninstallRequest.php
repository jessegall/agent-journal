<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Enums\ExtensionDataChoice;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * The uninstall dialog's answer: what happens to the data, whether a backup is made first, and the password.
 */
#[Scoped]
final class SettingExtensionUninstallRequest extends PasswordConfirmationRequest
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'dataChoice' => ['required', Rule::enum(ExtensionDataChoice::class)],
            'backup' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Whether the data goes too.
     */
    public function deletesData(): bool
    {
        return $this->enum('dataChoice', ExtensionDataChoice::class) === ExtensionDataChoice::Delete;
    }

    /**
     * Whether a backup is made before the data goes; on unless switched off.
     */
    public function backsUp(): bool
    {
        return $this->boolean('backup', true);
    }
}
