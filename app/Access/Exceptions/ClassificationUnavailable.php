<?php

declare(strict_types=1);

namespace App\Access\Exceptions;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\Shell\Exceptions\ShellRuleConflict;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;
use Throwable;

/**
 * The project's rules could not be read, so no command can be classified: explain and admission refuse with
 * classification-unavailable, and nothing falls back to rules cached for another project.
 *
 * @deprecated
 */
final class ClassificationUnavailable extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    private function __construct(public readonly AgentText $reason, AgentTextRenderer $texts, Throwable $previous)
    {
        parent::__construct("classification-unavailable: {$texts->render($reason)}", previous: $previous);
    }

    public static function storeFailed(Throwable $failure, AgentTextRenderer $texts): self
    {
        return new self(AgentText::of('core.shell.rules_unreadable'), $texts, $failure);
    }

    public static function conflicting(ShellRuleConflict $conflict, AgentTextRenderer $texts): self
    {
        return new self(
            AgentText::of('core.shell.rules_conflict', ['conflict' => $conflict->reason]),
            $texts,
            $conflict,
        );
    }

    protected function status(): int
    {
        return 503;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }
}
