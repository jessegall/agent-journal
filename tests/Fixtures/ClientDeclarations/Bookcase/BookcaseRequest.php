<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Bookcase;

use Illuminate\Foundation\Http\FormRequest;

final class BookcaseRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:20']];
    }

    /**
     * The words the bookcase is searched for, empty when none were given.
     */
    public function queryWords(): string
    {
        return $this->string('q')->toString();
    }

    /**
     * The bookcase the route names, empty when the route names none.
     */
    public function bookcase(): string
    {
        return (string) $this->route('bookcase');
    }
}
