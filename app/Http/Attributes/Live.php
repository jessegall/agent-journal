<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Http\Events\AgentActivityChanged;
use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
final readonly class Live
{
    /**
     * The events of an agent's activity, which a window that shows it also listens for.
     */
    public const array AGENT_ACTIVITY = [AgentActivityChanged::class];

    /**
     * @param  list<class-string>  $events
     */
    public function __construct(public array $events = []) {}
}
