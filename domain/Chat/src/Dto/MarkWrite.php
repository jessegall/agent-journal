<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\Data\CreateChatMarkData;
use PhpOption\Option;

/**
 * A checked chat mark ready to be written: its source, the one occurrence it stands for, its safe line and the sealed
 * content its dialog opens.
 */
final readonly class MarkWrite
{
    /**
     * @param  RunOrigin  $origin
     * @param  string  $owner  the class of the domain that declares the action
     * @param  string  $key
     * @param  int  $version
     * @param  MarkStep  $step
     * @param  string  $occurrence
     * @param  Option<string>  $processId  the process the mark shows; none for any other mark
     * @param  string  $preview  the safe muted words beside the line
     * @param  CreateChatMarkData  $data
     * @param  Option<string>  $snapshot  the sealed content; none for a mark of public facts only
     */
    public function __construct(
        public RunOrigin $origin,
        public string $owner,
        public string $key,
        public int $version,
        public MarkStep $step,
        public string $occurrence,
        public Option $processId,
        public string $preview,
        public CreateChatMarkData $data,
        public Option $snapshot,
    ) {}

    /**
     * Whether the line may be written only while its run goes on: every line but one of a step of the run itself.
     */
    public function needsUnstoppedRun(): bool
    {
        return $this->step->isNot(MarkStep::Lifecycle);
    }
}
