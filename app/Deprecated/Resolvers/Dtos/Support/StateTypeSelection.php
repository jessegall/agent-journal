<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

/**
 * The state types a caller asks about, by their keys.
 *
 * @deprecated
 */
final readonly class StateTypeSelection
{
    /**
     * @param  list<string>  $typeKeys
     */
    public function __construct(public array $typeKeys) {}
}
