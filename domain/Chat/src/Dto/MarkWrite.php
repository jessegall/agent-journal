<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\MarkStep;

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
     * @param  CreateChatMarkData  $data
     * @param  Option<string>  $preview  the safe muted words beside the line; none for a bare line
     * @param  Option<string>  $processId  the process the mark shows; none for any other mark
     * @param  Option<string>  $snapshot  the sealed content; none for a mark of public facts only
     * @param  Option<RecordReference>  $openedRecord  the record the line opens; none for a line that opens its dialog
     * @param  bool  $isInline  whether the line stands in the chat itself, outside the folded steps
     */
    public function __construct(
        public RunOrigin $origin,
        public string $owner,
        public string $key,
        public int $version,
        public MarkStep $step,
        public string $occurrence,
        public CreateChatMarkData $data,
        public Option $preview = new None(),
        public Option $processId = new None(),
        public Option $snapshot = new None(),
        public Option $openedRecord = new None(),
        public bool $isInline = false,
    ) {}

    /**
     * Whether the line may be written only while its run goes on: every line but one of a step of the run itself.
     */
    public function needsUnstoppedRun(): bool
    {
        return $this->step->isNot(MarkStep::Lifecycle);
    }
}
