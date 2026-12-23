<?php

declare(strict_types=1);

namespace Tests\Fixtures\EndpointRequests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The base request of every address about a shelf.
 */
#[Scoped]
class ShelfRequest extends FormRequest
{
    public function shelf(): string
    {
        return (string) $this->route('shelf');
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['width' => ['nullable', 'integer']];
    }
}
