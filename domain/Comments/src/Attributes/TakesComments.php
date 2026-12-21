<?php

declare(strict_types=1);

namespace Domain\Comments\Attributes;

use Attribute;

/**
 * Says that the records of a model take comments, so their header offers Comment. A model whose text can be commented on
 * takes them on words of that text too.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TakesComments
{
    /**
     * @param  bool  $isOnText
     * @param  string  $readerNote  the text that says which agent, by its :name, reads what is written
     * @param  string  $openNote  the text that says who reads it while no agent works on the record
     */
    public function __construct(
        public bool $isOnText = false,
        public string $readerNote = 'comments.section.read_by',
        public string $openNote = 'comments.section.read_by_none',
    ) {}
}
