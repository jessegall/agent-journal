<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelSections;

use Illuminate\Database\Eloquent\Model;

/**
 * A model whose Mutations section holds a yes-or-no answer about the record beside a change of it.
 */
final class PredicateAmongMutations extends Model
{
    // ----------[ Mutations ]----------

    public function isWaiting(): bool
    {
        return $this->getAttribute('status') === 'waiting';
    }

    public function close(): void
    {
        $this->setAttribute('status', 'closed');

        $this->save();
    }
}
