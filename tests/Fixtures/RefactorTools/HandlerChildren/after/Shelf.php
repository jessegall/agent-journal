<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerChildren;

use App\Engine\Domains\RootModel;

/**
 * A shelf with books.
 */
abstract class Shelf extends RootModel
{
    public function getBook(string $id): Book
    {
        return $this->books()->findOrFail($id);
    }
}
