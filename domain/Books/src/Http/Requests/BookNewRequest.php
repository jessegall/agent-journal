<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use App\Engine\Options\Option;
use Domain\Books\Enums\BookType;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of the page that makes a book.
 */
#[Scoped]
final class BookNewRequest extends BookRequest
{
    /**
     * The agent whose project the page asks for.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return ['writer' => ['sometimes', 'string', 'max:191']];
    }

    /**
     * The id of the agent chosen to write the book; none before one is chosen.
     *
     * @return Option<string>
     */
    public function writer(): Option
    {
        return Option::fromValue($this->validated('writer'));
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
