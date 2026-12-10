<?php

declare(strict_types=1);

namespace App\Processes\Exceptions;

use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use App\Support\Time\Dtos\TimingVerdict;
use RuntimeException;

/**
 * A test or check was refused before anything started because the caller's plan phase is not written yet.
 *
 * @deprecated
 */
final class PhaseTimingRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function by(TimingVerdict $verdict, AgentTextRenderer $texts): self
    {
        $notice = $texts->render('core.shell.nothing_started');

        return new self("phase-timing: {$texts->render($verdict->reason())} {$notice}");
    }

    protected function status(): int
    {
        return 409;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }
}
