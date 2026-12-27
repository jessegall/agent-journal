<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Models\ServiceIcon;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request for the icon of a service.
 */
#[Scoped]
final class ShowServiceIconRequest extends FormRequest
{
    /**
     * The icon in the address; the page is missing without one.
     */
    public function icon(): ServiceIcon
    {
        return ServiceIcon::query()->whereKey($this->route('icon'))->firstOrFail();
    }
}
