<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * One way an extension's name is written, its old and its new writing, and where a writing of it may start and end.
 */
final readonly class NameForm
{
    public function __construct(
        public string $old,
        public string $new,
        public NameFormShape $shape,
    ) {}

    /**
     * Whether the old writing at this place of the text stands on its own, not inside another word.
     */
    public function standsAt(string $text, int $at): bool
    {
        $before = $at === 0 ? ' ' : $text[$at - 1];
        $after = $text[$at + strlen($this->old)] ?? ' ';

        return $this->shape->mayFollow($before) && $this->shape->mayEndBefore($after);
    }

    /**
     * Whether the text already holds the new writing here, which starts with the old one, such as test_library_books.
     */
    public function isRenamedAt(string $text, int $at): bool
    {
        return str_starts_with($this->new, $this->old) && substr_compare($text, $this->new, $at, strlen($this->new)) === 0;
    }
}
