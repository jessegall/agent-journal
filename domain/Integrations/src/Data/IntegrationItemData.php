<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * One item of a list a service declares: the text its title field holds and the text of its detail field.
 */
final class IntegrationItemData extends JournalData
{
    public function __construct(
        #[Filled, Max(300)]
        public readonly string $title,
        #[Filled, Max(120)]
        public readonly string $detail,
    ) {}

    /**
     * Whether the title or the detail holds the words, whatever their case; every item holds no words.
     */
    public function matches(string $words): bool
    {
        return mb_stripos($this->title, $words) !== false || mb_stripos($this->detail, $words) !== false;
    }
}
