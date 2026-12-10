<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\PageSelection;

use Illuminate\Foundation\Http\FormRequest;

final class PageSelectionRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:20']];
    }

    /**
     * The words the record is searched for, empty when none were given.
     */
    public function queryWords(): string
    {
        return $this->string('q')->toString();
    }

    /**
     * The record the route names, empty when the route names none.
     */
    public function record(): string
    {
        return (string) $this->route('record');
    }
}
