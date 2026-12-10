<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\SettleSample;

use App\Deprecated\Shell\Data\SampleOutcome;
use App\Deprecated\Shell\ShellCommand;

/**
 * Judges a request's ended sample run: complete evidence moves the request on to its proof, anything else back to
 * the owner's approval with the attempt kept.
 *
 * @extends ShellCommand<SampleOutcome>
 *
 * @deprecated
 */
final readonly class SettleSampleCommand extends ShellCommand
{
    public function __construct(public string $shellRequestId) {}
}
