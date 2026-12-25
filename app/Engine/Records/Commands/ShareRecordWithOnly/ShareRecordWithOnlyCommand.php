<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\ShareRecordWithOnly;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Commands\RecordShareCommand;

/**
 * Shares a record with these others and nobody else, which ends the shares that are left out.
 *
 * @extends RecordShareCommand<mixed>
 */
#[PageCommand]
final readonly class ShareRecordWithOnlyCommand extends RecordShareCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $record  the record, written type:id
     * @param  list<string>  $audiences  each written actor:id or project:id
     */
    public function __construct(public string $record, public array $audiences = []) {}
}
