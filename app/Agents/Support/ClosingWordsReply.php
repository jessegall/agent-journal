<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Bus\Results\AfterCommit;
use App\Messages\Commands\SendMessage\SendMessageCommand;

/** A closing message and the editor update to keep after it was sent. */
final readonly class ClosingWordsReply
{
    public function __construct(
        public SendMessageCommand $message,
        private ClosingWordsAdmission|null $admission = null,
    ) {}

    public function afterSending(): AfterCommit|null
    {
        return $this->admission?->afterSending();
    }
}
