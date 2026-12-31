<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Extensions\Data\ExtensionScreenshotData;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request for one screenshot of a version of an extension.
 */
#[Scoped]
final class SettingExtensionScreenshotRequest extends SettingRequest
{
    /**
     * The version of the address, read once; a missing page for one that is gone.
     */
    public function version(): ExtensionVersion
    {
        return once(fn (): ExtensionVersion => ExtensionVersion::query()
            ->whereKey($this->route('version'))
            ->option()
            ->getOrThrow(new NotFoundHttpException()));
    }

    /**
     * The screenshot of the address among those the version shows; a missing page for any other file.
     */
    public function screenshot(): ExtensionScreenshotData
    {
        $name = $this->route('screenshot');

        return Option::fromValue(array_find(
            $this->version()->facts->screenshots,
            static fn (ExtensionScreenshotData $found): bool => $found->name === $name,
        ))->getOrThrow(new NotFoundHttpException());
    }
}
