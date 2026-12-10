<?php

declare(strict_types=1);

namespace App\Shell\Commands\AnswerShellRequest;

use App\Bus\Attributes\HandledBy;
use App\Shell\ShellCommand;

/**
 * A new proposal revision answers the shell request it was made for: a revision after a sample or proof starts the
 * collection again, and a complete one moves the request on to its evidence sample. Only opening and revising a rule
 * proposal run it.
 *
 * @extends ShellCommand<null>
 */
#[HandledBy(AnswerShellRequestHandler::class)]
final readonly class AnswerShellRequestCommand extends ShellCommand
{
    public function __construct(public string $shellRequestId, public string $ruleProposalId) {}
}
