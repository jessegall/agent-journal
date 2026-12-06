<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class RenameRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['name' => [
            'required',
            'string',
            'max:'.$this->characterLimit(),
        ]];
    }

    final public function name(): string
    {
        return $this->string('name')->toString();
    }

    abstract protected function characterLimit(): int;
}
