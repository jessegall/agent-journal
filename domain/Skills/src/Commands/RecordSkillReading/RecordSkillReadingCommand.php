<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\RecordSkillReading;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\SkillReadingData;

/**
 * Records one delivered read of a skill for the chat of the run that read it.
 *
 * @extends SkillCommand<void>
 */
final readonly class RecordSkillReadingCommand extends SkillCommand implements DisplayOnly, InternalCommand
{
    /**
     * @param  RunOrigin  $origin
     * @param  string  $id  a fresh id of this one read
     * @param  SkillReadingData  $reading
     */
    public function __construct(public RunOrigin $origin, public string $id, public SkillReadingData $reading) {}
}
