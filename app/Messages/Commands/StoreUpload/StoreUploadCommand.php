<?php

declare(strict_types=1);

namespace App\Messages\Commands\StoreUpload;

use App\Bus\Attributes\HandledBy;
use App\Messages\Dtos\IncomingFile;
use App\Messages\MessageCommand;
use App\Support\Data\RecordIdentity;

/**
 * Keeps a file the actor sent in the uploads place, as the actor's upload no message carries yet; the answer is the
 * upload's id. Only a composing message post runs it.
 *
 * @extends MessageCommand<RecordIdentity>
 */
#[HandledBy(StoreUploadHandler::class)]
final readonly class StoreUploadCommand extends MessageCommand
{
    public function __construct(public IncomingFile $file) {}
}
