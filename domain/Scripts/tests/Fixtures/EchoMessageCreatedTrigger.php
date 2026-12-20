<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptTrigger;
use Override;
use Tests\Engine\Fixtures\BoxStocked;

/**
 * A test trigger whose last part is MessageCreated too, so two groups share it.
 */
#[WordOf(EchoWordsDomain::class, 'MessageCreated', EchoNode::class)]
#[TriggeredBy(BoxStocked::class, 'agent')]
final readonly class EchoMessageCreatedTrigger implements ScriptTrigger
{
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return None::create();
    }
}
