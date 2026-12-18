<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEvents;

use App\Engine\Bus\Concerns\RaisesEvents;
use Illuminate\Database\Eloquent\Model;

/**
 * A shelf that raises a book's event, which the book raises itself.
 */
final class Shelf extends Model
{
    use RaisesEvents;

    public function addBook(): void
    {
        $this->save();

        $this->raise(new BookCreated());
        $this->raise(new ShelfUpdated());
    }
}
