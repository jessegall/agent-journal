<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\Contracts\ScriptScope;
use App\Engine\Scripting\ScriptRegistry;
use Override;

/**
 * Every agent: the actors the type of actor Agent holds, whichever domain adds it.
 */
final readonly class AgentScope implements ScriptScope
{
    public function __construct(private ScriptRegistry $registry) {}

    #[Override]
    public static function key(): string
    {
        return 'Agent';
    }

    #[Override]
    public function recipients(): array
    {
        return [
            'Agent',
        ];
    }

    #[Override]
    public function includes(Actor $actor, string $writerId): bool
    {
        $recipient = $this->registry->recipientOf($this->recipients()[0]);

        return $recipient->filter(static fn (ScriptRecipient $found): bool => $found->includes($actor))->isDefined();
    }
}
