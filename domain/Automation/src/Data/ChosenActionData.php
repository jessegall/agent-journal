<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What someone chose an automation to do: the key of the action and the values it does it with.
 */
final class ChosenActionData extends JournalData
{
    /**
     * The most characters the key of an action has.
     */
    public const int KEY_LIMIT = 100;

    /**
     * @param  string  $key
     * @param  array<string, string>  $input
     */
    public function __construct(
        #[Max(self::KEY_LIMIT)]
        public readonly string $key,
        public readonly array $input = [],
    ) {}
}
