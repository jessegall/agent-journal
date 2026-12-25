<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Books\Http\Layouts\BookPageLayout;
use Domain\Books\Http\Requests\BookPageShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of a book to read.
 */
#[TypeScript]
#[PageRequest(BookPageShowRequest::class)]
#[Route('/books/{book}/pages/{page}', 'books.pages.show', ['auth'])]
final class BookPageShowPage extends BookPageLayout {}
