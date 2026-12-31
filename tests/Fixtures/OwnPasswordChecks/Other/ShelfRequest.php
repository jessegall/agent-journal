<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnPasswordChecks\Other;

use Illuminate\Foundation\Http\FormRequest;

final class ShelfRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['password' => ['required']];
    }
}
