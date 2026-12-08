<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDecisions;

use Illuminate\Database\Eloquent\Model;

/**
 * A record that answers about its own columns, which a handler may ask.
 */
final class Note extends Model
{
    public function isArchived(): bool
    {
        return (bool) $this->getAttribute('archived');
    }
}
