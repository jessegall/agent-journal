<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when a store of project bundles is asked for without the ids that name it.
 */
final class BundleStoreNotNamed extends InvalidArgumentException
{
    /**
     * The store has no project.
     */
    public static function withoutProject(): self
    {
        return new self('A project bundle store needs a project id.');
    }

    /**
     * A bundle has no two record ids.
     */
    public static function withoutRecords(): self
    {
        return new self('A project bundle needs two record ids.');
    }
}
