<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\UpdateSharedLink;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Data\SharedLinkReceiptData;
use App\Engine\Records\RecordReference;
use App\Engine\Sharing\Dto\SharedLinkUpdate;

/**
 * Shows a newer page under the public link of a record.
 *
 * @extends Command<SharedLinkReceiptData>
 */
final readonly class UpdateSharedLinkCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public RecordReference $record, public SharedLinkUpdate $update) {}
}
