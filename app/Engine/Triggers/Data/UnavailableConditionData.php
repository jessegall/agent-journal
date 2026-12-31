<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * A saved condition whose trigger no running domain gives, kept as it was saved.
 */
final class UnavailableConditionData extends TriggerConditionData
{
    /**
     * @param  string  $key
     * @param  array<string, mixed>  $saved  the whole row as it was saved
     */
    public function __construct(string $key, public readonly array $saved)
    {
        parent::__construct($key);
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        return $this->saved;
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new None();
    }
}
