<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Contracts\RequiresPassword;
use App\Http\Support\ExtensionFrames;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The dialog's answer to deleting kept data: whether a backup is made first.
 */
#[Scoped]
final class SettingExtensionDeleteDataRequest extends SettingExtensionRequest implements RequiresPassword
{
    /**
     * The rules of what the dialog sends.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['backup' => ['nullable', 'boolean']];
    }

    /**
     * Whether a backup is made first; on unless switched off.
     */
    public function backsUp(): bool
    {
        return $this->boolean('backup', true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function confirmedAction(): string
    {
        $name = ExtensionFrames::nameOf($this->extension());

        return __('core.requests.extension.delete_data', ['name' => $name]);
    }
}
