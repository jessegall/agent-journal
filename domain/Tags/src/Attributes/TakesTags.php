<?php

declare(strict_types=1);

namespace Domain\Tags\Attributes;

use Attribute;

/**
 * Says that the records of a model take tags, with the page that lists them and the words for them.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TakesTags
{
    /**
     * @param  string  $list  the route of the page that lists the records
     * @param  string  $title  the text that names that list
     * @param  string  $count  the text that counts the records, such as 3 notes
     */
    public function __construct(
        public string $list,
        public string $title,
        public string $count,
    ) {}
}
