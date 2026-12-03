<?php

declare(strict_types=1);

namespace App\Messages\Commands\StoreUpload;

use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;
use App\Messages\Dtos\IncomingFile;

/**
 * Keeps a file the actor sent in the uploads place, as the actor's upload no message carries yet; the answer is the
 * upload's id. Only a composing message post runs it.
 *
 * @extends Command<string>
 */
#[RepeatableRead]
final readonly class StoreUploadCommand extends Command
{
    public function __construct(public IncomingFile $file) {}
}
