<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\Contracts\ScriptRun;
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
    public function send(ScriptRun $run, string $text): ContextLine|Command
    {
        return $run->lineOf($text);
    }
}
