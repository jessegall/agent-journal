<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The fingerprint of what its owner saw would be lost with the project; none when nobody looked, as for an agent.
 */
final class DeleteProjectData extends CommandData
{
    /**
     * @param  Option<string>  $agreedDigest
     * @param  Option<string>  $destination  the project what stays of it goes to, such as its tasks, or no project; none
     *                                       when nobody said
     */
    public function __construct(
        public readonly Option $agreedDigest,
        public readonly Option $destination,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Option<string>  $agreedDigest
     * @param  string|Option<string>  $destination
     * @return static
     */
    public static function new(
        string|Option $agreedDigest = new None(),
        string|Option $destination = new None(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
