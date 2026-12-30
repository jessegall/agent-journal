<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelDocuments;

use Illuminate\Database\Eloquent\Model;
use Override;
use RuntimeException;

/**
 * A model that the model documentation cannot read, as making it throws.
 */
final class UnreadableModel extends Model
{
    #[Override]
    protected function initializeTraits(): void
    {
        throw new RuntimeException('This model cannot be read.');
    }
}
