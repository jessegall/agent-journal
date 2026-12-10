<?php

declare(strict_types=1);

namespace App\Support\Assign;

/**
 * Who holds a record, as a card shows it: the assignment, whose reference a deliberate change must name, and the
 * holder's display name.
 *
 * @deprecated
 */
final readonly class AssignmentHolder
{
    public function __construct(
        public Assignment $assignment,
        public string $name,
    ) {}

    public function holder(): AssigneeIdentity
    {
        return $this->assignment->holder();
    }

    public function reference(): AssignmentReference
    {
        return $this->assignment->reference;
    }
}
