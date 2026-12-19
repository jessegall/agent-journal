<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OmittedValues;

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
