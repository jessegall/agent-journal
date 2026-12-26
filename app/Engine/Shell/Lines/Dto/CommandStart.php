<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Engine\Data\JournalDto;

/**
 * Where the command behind the wrappers of a segment starts, such as after sudo or docker exec app.
 */
final class CommandStart extends JournalDto
{
    /**
     * @param  int  $start  its place among the program of the segment and the arguments after it
     * @param  bool  $isInContainer  whether a wrapper runs it in a container
     */
    public function __construct(public readonly int $start, public readonly bool $isInContainer) {}
}
