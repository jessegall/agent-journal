<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use App\Engine\Domains\RootModel;
use Attribute;

/**
 * Says that a record is a part of another one, such as a page of a book: whoever finds that one finds its parts.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ListedWithin
{
    /**
     * @param  class-string<RootModel>  $whole  the class of the record it is a part of
     * @param  literal-string  $column  the column with the id of that record
     */
    public function __construct(public string $whole, public string $column) {}
}
