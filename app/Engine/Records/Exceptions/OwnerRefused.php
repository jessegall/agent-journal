<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Records\Enums\OwnerGroup;

/**
 * The refusal of an owner that is no group of a list and nobody the journal has.
 */
final class OwnerRefused extends DomainRefusal
{
    /**
     * @param  string  $words
     * @param  list<OwnerGroup>  $groups
     * @return self
     */
    public static function unknown(string $words, array $groups): self
    {
        return new self('records.owner_unknown', __('core.engine.records.owner_refused.unknown', [
            'owner' => $words,
            'groups' => implode(', ', array_column($groups, 'value')),
        ]), 'owner');
    }
}
