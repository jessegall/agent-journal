<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\Sharing\Concerns\ParsesShareRoot;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The root record the owner's share preview page shows, from its route.
 *
 * @deprecated
 */
#[Scoped]
final class SharePreviewPageRequest extends FormRequest
{
    use ParsesShareRoot;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
