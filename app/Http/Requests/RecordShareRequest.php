<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Records\RecordReference;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request about sharing a record, which names it by its type and id and nothing else.
 */
#[Scoped]
#[FailOnUnknownFields]
abstract class RecordShareRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'alpha_dash:ascii'],
            'id' => ['required', 'string', 'ulid'],
        ];
    }

    /**
     * The record the request names.
     */
    public function reference(): RecordReference
    {
        return new RecordReference($this->string('type')->toString(), $this->string('id')->toString());
    }
}
