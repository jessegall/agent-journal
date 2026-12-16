<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Pages\Enums\MarkStep;

/**
 * Where a chat mark comes from: the run it belongs to, the class that writes it, the action it shows, when it is
 * written and the id of what it stands for, such as a hook call, a process or a fresh id of one action.
 */
final readonly class MarkSource
{
    /**
     * @param  RunOrigin  $origin
     * @param  class-string  $writer
     * @param  string  $action  the tool class the line shows, or the action's own key for a line of no tool
     * @param  MarkStep  $step
     * @param  string  $id
     */
    public function __construct(
        public RunOrigin $origin,
        public string $writer,
        public string $action,
        public MarkStep $step,
        public string $id,
    ) {}
}
