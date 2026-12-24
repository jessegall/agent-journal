<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\CommandData;
use App\Engine\Records\Attributes\RecordReferenceText;
use Illuminate\Http\UploadedFile;

/**
 * What someone asks the agent of a chat to make an automation of.
 */
final class AskForAutomationData extends CommandData
{
    /**
     * @param  string  $place  the chat of the agent, where the automation will stand
     * @param  string  $body  the wish in the words of the user
     * @param  string  $timezone  the time zone of the user, which a time is meant in
     * @param  list<UploadedFile>  $files
     */
    public function __construct(
        #[RecordReferenceText]
        public readonly string $place,
        public readonly string $body,
        public readonly string $timezone,
        public readonly array $files = [],
    ) {}
}
