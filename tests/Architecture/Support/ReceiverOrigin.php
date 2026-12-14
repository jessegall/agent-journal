<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the object a model method calls on comes from, as far as its own code shows.
 */
enum ReceiverOrigin
{
    use ComparesSelf;
    case Itself;
    case NewRecord;
    case SelfQuery;
    case Relation;
    case Property;
    case SameClass;
    case DifferentClass;
    case DifferentQuery;
    case Unknown;

    /**
     * Whether a write on it stays on the model's own row, or on the new row its static constructor makes.
     */
    public function isSameRecord(): bool
    {
        return $this === self::Itself || $this === self::NewRecord;
    }

    /**
     * Whether a call on it is a query builder step of its own class or on the object itself.
     */
    public function isSameSide(): bool
    {
        return $this->isSameRecord() || $this === self::SelfQuery || $this === self::Relation;
    }

    /**
     * Whether it is a query or a relation, whose further steps answer the same kind of rows.
     */
    public function isQuery(): bool
    {
        return $this === self::SelfQuery || $this === self::DifferentQuery || $this === self::Relation;
    }

    /**
     * The origin of the row a query of this origin answers.
     */
    public function recordOfQuery(): self
    {
        return match ($this) {
            self::SelfQuery => self::SameClass,
            self::DifferentQuery => self::DifferentClass,
            default => self::Unknown,
        };
    }
}
