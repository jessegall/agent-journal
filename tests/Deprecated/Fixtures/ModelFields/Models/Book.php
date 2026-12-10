<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelFields\Models;

use App\Deprecated\Models\Support\JournalModel;
use Tests\Fixtures\ModelFields\Resources\BookResource;

/**
 * A stored book, sent out as its BookResource.
 *
 * @property string $title
 * @property int $page_count
 * @property string $bookcase_label
 */
final class Book extends JournalModel
{
    public function asResource(): BookResource
    {
        return BookResource::from($this);
    }
}
