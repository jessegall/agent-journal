<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProveReader;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * An agent or a user asks the journal to prove a request's draft reader against the real sample runs it names; the
 * answer is the proof, after which the request awaits the owner's approval.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(ProveReaderHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Test, record: 'requestId')]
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
