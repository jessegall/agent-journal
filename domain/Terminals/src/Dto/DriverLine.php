<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Enums\WaiterAction;

/**
 * A line the waiter gives its driver, and how it gets there.
 */
final class DriverLine extends JournalDto
{
    /**
     * @param  string  $text
     * @param  Option<string>  $deliveryMethod  none for a run of no terminal chat
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $deliveryMethod = new None(),
    ) {}

    /**
     * A line that sets the model, the effort or the window of the driver.
     */
    public static function ofSetting(string $text): self
    {
        return new self($text, new Some(WaiterAction::TypeSetting->value));
    }
}
