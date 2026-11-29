<?php

declare(strict_types=1);

namespace App\Projects\Enums;

/**
 * How a clone of an import ended, as its helper prints it: published, stale, or one bounded failure category.
 */
enum ProjectCloneResult: string
{
    case Published = 'ok';
    case Stale = 'stale';
    case Network = 'network';
    case NotFoundOrPrivate = 'not-found-or-private';
    case StorageFull = 'storage-full';
    case Empty = 'empty';
    case RefusedUrl = 'refused-url';

    /**
     * The result the helper's first printed word names; anything else reads as a network failure, to be tried again.
     */
    public static function fromPrinted(string $printed): self
    {
        $word = strtok(trim($printed), " \n") ?: '';

        return self::tryFrom($word) ?? self::Network;
    }

    /**
     * Why the import failed, in the words its owner reads; none for a published or stale one.
     */
    public function failureText(): string
    {
        return match ($this) {
            self::Published, self::Stale => '',
            self::Network => 'The repository could not be reached: try again.',
            self::NotFoundOrPrivate => 'The repository was not found, or it is private.',
            self::StorageFull => 'The journal host ran out of storage while loading it.',
            self::Empty => 'The repository holds no commit yet.',
            self::RefusedUrl => 'The address was refused.',
        };
    }
}
