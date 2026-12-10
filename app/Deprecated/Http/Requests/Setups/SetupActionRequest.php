<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Setups;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A change to one of the owner's setup runs, made from the revision of it the page showed.
 *
 * @deprecated
 */
#[Scoped]
final class SetupActionRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['revision' => [
            'required',
            'integer',
            'min:1',
        ]];
    }

    public function revision(): int
    {
        return $this->integer('revision');
    }
}
