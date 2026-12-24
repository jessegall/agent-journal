<?php

declare(strict_types=1);

namespace Domain\Automation\Attributes;

use App\Engine\Bus\Contracts\EventSource;
use Attribute;

/**
 * Names a saved trigger and the event that supplies its facts.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TriggeredOn
{
    /**
     * @param  string  $key
     * @param  class-string<EventSource>  $source
     */
    public function __construct(public string $key, public string $source) {}
}
