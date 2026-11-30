<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use Domain\Documents\Http\Requests\Concerns\ReadsLibraryFilters;
use Illuminate\Foundation\Http\FormRequest;

final class ListRecordsRequest extends FormRequest
{
    use ReadsLibraryFilters;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...$this->libraryRules(),
            'document' => ['nullable', 'integer', 'min:1', 'prohibits:report'],
            'report' => ['nullable', 'integer', 'min:1', 'prohibits:document'],
        ];
    }

    public function documentNumber(): int|null
    {
        return $this->filled('document') ? $this->integer('document') : null;
    }

    public function reportNumber(): int|null
    {
        return $this->filled('report') ? $this->integer('report') : null;
    }
}
