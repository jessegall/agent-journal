<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\Sharing\Concerns\ParsesShareRoot;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's selection for a share preview: the root from the route and the ids of the linked records selected.
 *
 * @deprecated
 */
#[Scoped]
final class SaveSharePreviewRequest extends FormRequest
{
    use ParsesShareRoot;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'selected' => [
                'present',
                'array',
                'max:1000',
            ],
            'selected.*' => [
                'string',
                'ulid',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public function selectedIds(): array
    {
        $selected = array_map(strval(...), $this->array('selected'));

        return array_values($selected);
    }
}
