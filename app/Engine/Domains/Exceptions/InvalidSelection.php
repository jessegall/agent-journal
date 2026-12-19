<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when code selects records in a way no read can follow.
 */
final class InvalidSelection extends InvalidArgumentException
{
    /**
     * One of the ids is blank.
     */
    public static function blankId(): self
    {
        return new self('An id is blank.');
    }

    /**
     * A list of arguments has keys.
     */
    public static function keyedList(): self
    {
        return new self('A list was given with keys.');
    }

    /**
     * The limit lets no record through.
     */
    public static function limitBelowOne(): self
    {
        return new self('A limit is at least one.');
    }

    /**
     * The filters could read every record there is.
     */
    public static function unbounded(): self
    {
        return new self('Say which records to read, or how many at most.');
    }

    /**
     * The filters load more than the read gives back.
     */
    public static function loadsMore(): self
    {
        return new self('These filters load more than this read gives back.');
    }

    /**
     * The filters select another kind of record than the one read.
     */
    public static function ofAnotherRecord(): self
    {
        return new self('These filters are of another kind of record.');
    }

    /**
     * Both ids and filters were given.
     */
    public static function idsBesideFilters(): self
    {
        return new self('Give ids or filters, not both: a chain takes ids with only().');
    }
}
