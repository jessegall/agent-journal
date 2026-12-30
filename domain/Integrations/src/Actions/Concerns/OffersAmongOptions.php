<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions\Concerns;

use Override;

/**
 * Offers, of the chosen values of a profile grant, those that are among its options.
 */
trait OffersAmongOptions
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offeredAmong(array $values): array
    {
        if ($values === []) {
            return [];
        }

        $offered = array_column($this->options(), 'value');

        return array_values(array_intersect($values, $offered));
    }
}
