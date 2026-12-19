<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;

/**
 * A tool a run requested to use: the hook call it came with, what the tool was given, what it answered and printed
 * once it finished, and the folder the run works in.
 */
final class DriverRunToolCall extends JournalDto
{
    /**
     * @param  DriverRunHookCallResource  $request
     * @param  string  $input  everything the tool was given, as JSON text
     * @param  Option<string>  $output  everything the tool answered, as JSON text; none while it has not finished
     * @param  Option<string>  $printed  none while it has not finished, and when it printed nothing
     * @param  Option<string>  $workingFolder  the folder the run works in, when it is known
     */
    public function __construct(
        public readonly DriverRunHookCallResource $request,
        public readonly string $input,
        public readonly Option $output,
        public readonly Option $printed,
        public readonly Option $workingFolder,
    ) {}

    /**
     * The name of the tool, as the program calls it.
     */
    public function toolName(): string
    {
        return $this->request->toolName->get();
    }
}
