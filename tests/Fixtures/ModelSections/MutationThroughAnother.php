<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelSections;

use Illuminate\Database\Eloquent\Model;

/**
 * A model with a mutation that answers whether it changed anything and saves through the one beside it.
 */
final class MutationThroughAnother extends Model
{
    // ----------[ Mutations ]----------

    public function closeWith(string $reason): bool
    {
        if ($reason === '') {
            return false;
        }

        $this->close();

        return true;
    }

    public function close(): void
    {
        $this->setAttribute('status', 'closed');

        $this->save();
    }
}
