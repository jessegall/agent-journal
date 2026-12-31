<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Extensions\ExtensionList;
use App\Http\Contracts\RequiresPassword;
use App\Http\Support\ExtensionFrames;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Installs the version of the address, once the user typed their password.
 */
#[Scoped]
final class SettingExtensionInstallRequest extends SettingExtensionVersionRequest implements RequiresPassword
{
    public function __construct(private readonly ExtensionList $list)
    {
        parent::__construct();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function confirmedAction(): string
    {
        $extension = $this->version()->extension;
        $isUpdate = $this->list->installedAs($extension->package)->isDefined();
        $word = $isUpdate ? 'update' : 'install';
        $name = ExtensionFrames::nameOf($extension);

        return __("core.pages.settings.extensions.{$word}_title", ['name' => $name]);
    }
}
