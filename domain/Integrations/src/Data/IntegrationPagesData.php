<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;

/**
 * The pages of a service: where connecting starts, and the reads shown as lists.
 */
final class IntegrationPagesData extends JournalData
{
    /**
     * @param  string  $connect
     * @param  list<string>  $lists
     */
    public function __construct(
        public readonly string $connect,
        public readonly array $lists,
    ) {}
}
