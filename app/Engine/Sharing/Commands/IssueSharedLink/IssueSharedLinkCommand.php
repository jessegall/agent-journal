<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\IssueSharedLink;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Data\SharedLinkReceiptData;
use App\Engine\Records\RecordReference;
use App\Engine\Sharing\Dto\SharedLinkIssue;

/**
 * Gives a record its public link, or replaces the one it has.
 *
 * @extends Command<SharedLinkReceiptData>
 */
final readonly class IssueSharedLinkCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public RecordReference $record, public SharedLinkIssue $issue) {}
}
