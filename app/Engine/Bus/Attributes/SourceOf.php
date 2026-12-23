<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Bus\Contracts\BusMessage;
use Attribute;

/**
 * Names the event the class gives the facts of.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SourceOf
{
    /**
     * @param  class-string<BusMessage>  $event
     * @param  bool  $hasWords
     */
    public function __construct(public string $event, public bool $hasWords = true) {}
}
