<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\LinkSessionOrigin;

use App\Deprecated\Sessions\SessionCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Links a record a handler made to the agent session it came from; a link that exists is left as it is. Only the
 * document commands that make a document, a report, a draft, a revision or an upload run it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class LinkSessionOriginCommand extends SessionCommand
{
    public function __construct(public RecordIdentity $record, public RecordIdentity $origin) {}
}
