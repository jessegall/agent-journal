<?php

declare(strict_types=1);

namespace App\Hosts\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A start whose workspace has no source: an environment with none declared, a linked folder that is gone, or an
 * import; no container and no start is made.
 */
final class WorkspaceSourceMissing extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function for(string $environment): self
    {
        return new self("The environment {$environment} has no workspace source: declare it in AGENTS_WORKSPACES.");
    }

    public static function forLinkedFolder(string $bindingId): self
    {
        return new self("The linked folder {$bindingId} is revoked or gone, so its agent has no workspace.");
    }

    public static function forImport(): self
    {
        return new self('This project is not loaded from Git yet, so its agent has no workspace.');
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
