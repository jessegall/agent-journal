<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Dto\WebPage;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Carbon\CarbonInterface;
use Closure;

/**
 * A tool a run requested to use: the hook call it came with, what the tool was given, what it answered and printed
 * once it finished, and the folder the run works in.
 */
final class DriverRunToolCall extends JournalDto
{
    /**
     * The input of a call that was given nothing, or of which nothing may be kept.
     */
    private const string NO_INPUT = 'null';

    /**
     * @param  DriverRunHookCallResource  $request
     * @param  string  $input  everything the tool was given, as JSON text
     * @param  Option<string>  $output  everything the tool answered, as JSON text; none while it has not finished
     * @param  Option<string>  $printed  none while it has not finished, and when it printed nothing
     * @param  Option<string>  $workingFolder  the folder the run works in, when it is known
     * @param  list<WebPage>  $webPages  the pages a search on the web found
     * @param  Option<CarbonInterface>  $finishedAt  none while it has not finished
     * @param  Option<string>  $purpose  what the agent wrote with a command that it does; none when it wrote nothing
     * @param  bool  $isAboutFile  whether the tool reads or changes one file
     * @param  bool  $hasFailed
     */
    public function __construct(
        public readonly DriverRunHookCallResource $request,
        public readonly string $input,
        public readonly Option $output,
        public readonly Option $printed,
        public readonly Option $workingFolder,
        public readonly array $webPages = [],
        public readonly Option $finishedAt = new None(),
        public readonly Option $purpose = new None(),
        public readonly bool $isAboutFile = false,
        public readonly bool $hasFailed = false,
    ) {}

    /**
     * The name of the tool, as the driver calls it.
     */
    public function toolName(): string
    {
        return $this->request->toolName->get();
    }

    /**
     * Whether the tool is of the type.
     */
    public function isOf(ToolType $type): bool
    {
        return $this->request->toolType->is($type);
    }

    /**
     * Whether the journal refused the call.
     */
    public function isRefused(): bool
    {
        return $this->request->refusal->isDefined();
    }

    /**
     * The call as its tool's name alone: without what it was given, what it answered and the words for what it does.
     */
    public function withheld(): self
    {
        return clone ($this, [
            'request' => $this->request->withoutDetail(),
            'input' => self::NO_INPUT,
            'output' => new None(),
            'printed' => new None(),
            'webPages' => [],
            'purpose' => new None(),
        ]);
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
     * Whether it is known what the tool was given; nothing is kept of one that carries a key or a sign-in.
     */
    public function hasInput(): bool
    {
        return $this->input !== self::NO_INPUT;
    }

    /**
     * Whether the call says which command it ran or which file it read; one that only loads a tool does not.
     */
    public function hasDetail(): bool
    {
        return $this->request->detail->isDefined();
    }
}
