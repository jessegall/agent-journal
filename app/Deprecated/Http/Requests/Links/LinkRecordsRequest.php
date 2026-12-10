<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Links;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The two records a link joins, named as users name them, such as doc 12 and task 7.
 *
 * @deprecated
 */
#[Scoped]
final class LinkRecordsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'source' => [
                'required',
                'string',
                'max:64',
            ],
            'target' => [
                'required',
                'string',
                'max:64',
            ],
        ];
    }

    /**
     * The source as it was named, such as doc 12.
     */
    public function sourceReference(): string
    {
        return $this->string('source')->toString();
    }

    /**
     * The target as it was named, such as task 7.
     */
    public function targetReference(): string
    {
        return $this->string('target')->toString();
    }
}
