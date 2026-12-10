<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ProveReader;

use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * An agent or a user asks the journal to prove a request's draft reader against the real sample runs it names; the
 * answer is the proof, after which the request awaits the owner's approval.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class ProveReaderCommand extends ShellCommand
{
    /**
     * @param  list<string>  $runIds
     */
    public function __construct(
        public string $requestId,
        public string $readerRevisionId,
        public array $runIds,
    ) {}
}
