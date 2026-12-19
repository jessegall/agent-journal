<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;

/**
 * The fingerprint of what its owner saw would be lost with the project; none when nobody looked, as for an agent.
 */
final class DeleteProjectData extends CommandData
{
    /**
     * @param  Option<string>  $agreedDigest
     */
    public function __construct(
        public readonly Option $agreedDigest,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Option<string>|null  $agreedDigest
     * @return static
     */
    public static function new(string|Option|null $agreedDigest = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
