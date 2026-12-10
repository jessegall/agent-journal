<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests;

use App\Deprecated\Support\RecordReference;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request about one record, named as users name it, such as doc 12.
 *
 * @deprecated
 */
abstract class RecordTargetRequest extends FormRequest
{
    /**
     * The rules of the target field.
     *
     * @return list<string>
     */
    protected function targetRules(): array
    {
        return [
            'required',
            'string',
            'max:64',
        ];
    }

    /**
     * The record the request's target field names, as users name it, such as doc 12.
     */
    public function targetReference(): RecordReference
    {
        return RecordReference::parse($this->string('target')->toString());
    }
}
