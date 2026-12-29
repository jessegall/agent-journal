<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Extensions\Models\Extension;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Scoped]
final class SettingExtensionRequest extends SettingRequest
{
    /**
     * The extension of the address, read once; a missing page for one that is gone.
     */
    public function extension(): Extension
    {
        return once(fn (): Extension => Extension::query()
            ->whereKey($this->route('extension'))
            ->option()
            ->getOrThrow(new NotFoundHttpException()));
    }
}
