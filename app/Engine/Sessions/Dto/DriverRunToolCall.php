<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Dto\WebPage;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Closure;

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
     * @param  list<WebPage>  $webPages  the pages a search on the web found
     */
    public function __construct(
        public readonly DriverRunHookCallResource $request,
        public readonly string $input,
        public readonly Option $output,
        public readonly Option $printed,
        public readonly Option $workingFolder,
        public readonly array $webPages = [],
    ) {}

    /**
     * The name of the tool, as the driver calls it.
     */
    public function toolName(): string
    {
        return $this->request->toolName->get();
    }

    /**
     * The call of a tool that reads or changes one file, with that file named by the path; any other call as it is.
     *
     * @param  Closure(string): string  $pathOf  gives the path to show for the one the tool was given
     * @return self
     */
    public function withFilePath(Closure $pathOf): self
    {
        if ($this->request->toolType->isNotOneOf(ToolType::Read, ToolType::Write)) {
            return $this;
        }

        return $this->request->detail
            ->map($pathOf)
            ->map($this->request->withDetail(...))
            ->map(fn (DriverRunHookCallResource $request): self => clone ($this, ['request' => $request]))
            ->getOrElse($this);
    }

    /**
     * Whether the call says which command it ran or which file it read; one that only loads a tool does not.
     */
    public function hasDetail(): bool
    {
        return $this->request->detail->isDefined();
    }
}
