<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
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

    /**
     * The new name, as sent.
     */
    final public function name(): string
    {
        return $this->string('name')->toString();
    }

    /**
     * The most characters the name may hold.
     */
    abstract protected function characterLimit(): int;
}
