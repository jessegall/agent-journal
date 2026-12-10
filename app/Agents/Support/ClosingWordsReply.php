<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Bus\Command;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use PhpOption\Option;

/** A closing message and the upkeep of the editor binding it went through, when it went through one. 
 * @deprecated
 */
final readonly class ClosingWordsReply
{
    /**
     * @param  Option<Command<null>>  $admission
     */
    public function __construct(
        public SendMessageCommand $message,
        public Option $admission,
    ) {}
}
