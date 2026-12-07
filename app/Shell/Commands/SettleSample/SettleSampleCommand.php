<?php

declare(strict_types=1);

namespace App\Shell\Commands\SettleSample;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\SampleOutcome;
use App\Shell\ShellCommand;

/**
 * Judges a request's ended sample run: complete evidence moves the request on to its proof, anything else back to
 * the owner's approval with the attempt kept.
 *
 * @extends ShellCommand<SampleOutcome>
 */
#[HandledBy(SettleSampleHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
final readonly class SettleSampleCommand extends ShellCommand
{
    public function __construct(public string $shellRequestId) {}
}
