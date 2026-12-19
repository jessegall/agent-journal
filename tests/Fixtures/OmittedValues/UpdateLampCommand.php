<?php

declare(strict_types=1);

namespace Tests\Fixtures\OmittedValues;

use App\Engine\Bus\Command;

/**
 * Changes a lamp.
 *
 * @extends Command<null>
 */
final readonly class UpdateLampCommand extends Command
{
    public function __construct(public UpdateLampData $data) {}
}
