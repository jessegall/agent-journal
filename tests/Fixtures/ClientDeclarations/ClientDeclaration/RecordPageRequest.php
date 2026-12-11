<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use Illuminate\Foundation\Http\FormRequest;

final class RecordPageRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
