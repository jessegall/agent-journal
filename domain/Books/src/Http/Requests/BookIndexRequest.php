<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request of the list of books.
 */
#[Scoped]
final class BookIndexRequest extends FormRequest
{
    /**
     * The list has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
