<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\UntagTypes;

use Domain\Tags\Commands\TagCommand;

/**
 * Takes every tag off the records of these types.
 *
 * @extends TagCommand<null>
 */
final readonly class UntagTypesCommand extends TagCommand
{
    /**
     * @param  list<string>  $types
     */
    public function __construct(public array $types) {}
}
