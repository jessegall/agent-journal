<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Data\ScriptDeliveryData;
use App\Engine\States\ContextLine;
use Override;

/**
 * A connected workspace as a type of actor: an actor whose name starts with Workspace, which reads what a script sends
 * as a line.
 */
final readonly class WorkspaceRecipient implements ScriptRecipient
{
    /**
     * The name start.
     */
    public const string NAME_START = 'Workspace';

    #[Override]
    public static function key(): string
    {
        return 'Workspace';
    }

    #[Override]
    public function includes(Actor $actor): bool
    {
        return str_starts_with($actor->name(), self::NAME_START);
    }

    #[Override]
    public function readsReplies(): bool
    {
        return true;
    }

    #[Override]
    public function send(string $actorId, ScriptDeliveryData $delivery, string $text): void {}
}
