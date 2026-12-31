<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

/**
 * The action of an automation as an agent reads it: without its input when it works outside the chat.
 */
final class ActionAnswerData extends JournalData
{
    /**
     * @param  string  $key
     * @param  array<string, string>|Optional  $input
     */
    public function __construct(
        public readonly string $key,
        #[KeyedByName('each input of the action')]
        public readonly array|Optional $input = new Optional(),
    ) {}
}
