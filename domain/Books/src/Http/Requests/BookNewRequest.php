<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use App\Engine\Options\Option;
use Domain\Books\Enums\BookType;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of the page that makes a book.
 */
#[Scoped]
final class BookNewRequest extends FormRequest
{
    /**
     * The page has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The type the address names; not found when there is no such type.
     */
    public function type(): BookType
    {
        $type = BookType::tryFrom((string) $this->route('type'));

        return Option::fromValue($type)->getOrThrow(new NotFoundHttpException());
    }
}
