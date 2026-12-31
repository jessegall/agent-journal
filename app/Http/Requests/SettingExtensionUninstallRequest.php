<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Contracts\RequiresPassword;
use App\Http\Enums\ExtensionDataChoice;
use App\Http\Support\ExtensionFrames;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * The uninstall dialog's answer: what happens to the data, and whether a backup is made first.
 */
#[Scoped]
final class SettingExtensionUninstallRequest extends SettingExtensionRequest implements RequiresPassword
{
    /**
     * The rules of what the dialog sends.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function confirmedAction(): string
    {
        $name = ExtensionFrames::nameOf($this->extension());

        $words = $this->deletesData() ? 'uninstall_with_data' : 'uninstall';

        return __("core.requests.extension.{$words}", ['name' => $name]);
    }
}
