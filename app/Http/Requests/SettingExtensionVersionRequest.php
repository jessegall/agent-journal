<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Extensions\Models\ExtensionVersion;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Scoped]
final class SettingExtensionVersionRequest extends SettingRequest
{
    /**
     * The version of the address with its extension, read once; a missing page for one that is gone.
     */
    public function version(): ExtensionVersion
    {
        return once(fn (): ExtensionVersion => ExtensionVersion::query()
            ->with('extension')
            ->whereKey($this->route('version'))
            ->option()
            ->getOrThrow(new NotFoundHttpException()));
    }
}
