<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Options\Option;
use Override;

/**
 * Lets a relation match the records it read to their parents by an id column that may be an Option.
 */
trait MatchesOptionKeys
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function getDictionaryKey($attribute)
    {
        $key = Option::ensure($attribute)->getOrElse(null);

        return parent::getDictionaryKey($key);
    }
}
