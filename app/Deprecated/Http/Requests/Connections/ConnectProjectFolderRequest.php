<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Connections;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The exported folder the owner connects, and the label its project gets.
 *
 * @deprecated
 */
#[Scoped]
final class ConnectProjectFolderRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'exportId' => [
                'required',
                'string',
                'max:64',
            ],
            'label' => [
                'required',
                'string',
                'max:120',
            ],
        ];
    }

    public function exportId(): string
    {
        return $this->string('exportId')->value();
    }

    public function label(): string
    {
        return $this->string('label')->value();
    }
}
