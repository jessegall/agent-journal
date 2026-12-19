<?php

declare(strict_types=1);

namespace Domain\Comments\Contracts;

use App\Engine\Domains\RootModel;

/**
 * A type of record that takes comments, whose menu offers Comment.
 */
abstract readonly class CommentTarget
{
    /**
     * The class of the records.
     *
     * @return class-string<RootModel>
     */
    abstract public static function recordClass(): string;

    /**
     * Whether Comment stands among the leading actions of the record, as a button.
     */
    public static function isLeading(): bool
    {
        return false;
    }
}
