<?php

declare(strict_types=1);

namespace Domain\Tags\Dto;

use App\Engine\Domains\RootModel;
use Domain\Tags\Attributes\TakesTags;

/**
 * A sort of record that takes tags.
 */
final readonly class TaggableType
{
    /**
     * @param  string  $type  the word its references are written with, such as task
     * @param  class-string<RootModel>  $model
     * @param  TakesTags  $tags
     */
    public function __construct(
        public string $type,
        public string $model,
        public TakesTags $tags,
    ) {}

    /**
     * The name of the list its records stand in.
     */
    public function title(): string
    {
        return __($this->tags->title);
    }

    /**
     * How many of its records there are, in words.
     */
    public function countWords(int $count): string
    {
        return trans_choice($this->tags->count, $count);
    }
}
