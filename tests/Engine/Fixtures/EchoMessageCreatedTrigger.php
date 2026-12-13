<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * A test trigger whose last part is MessageCreated too, so two groups share it.
 */
final readonly class EchoMessageCreatedTrigger implements ScriptTrigger
{
    #[Override]
    public static function key(): string
    {
        return 'MessageCreated';
    }

    #[Override]
    public function source(): string
    {
        return BoxStocked::class;
    }

    #[Override]
    public function recipients(): array
    {
        return [
            'agent',
        ];
    }

    #[Override]
    public function values(): string
    {
        return EchoNode::class;
    }

    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return None::create();
    }
}
