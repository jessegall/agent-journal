<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\IntegrationConnect;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The pages a service file offers: where connecting starts, and the reads shown as lists.
 */
final class IntegrationPagesData extends JournalData
{
    /**
     * @param  IntegrationConnect  $connect
     * @param  list<string>  $lists
     */
    public function __construct(
        public readonly IntegrationConnect $connect,
        #[Present, Max(16)]
        public readonly array $lists,
    ) {}
}
