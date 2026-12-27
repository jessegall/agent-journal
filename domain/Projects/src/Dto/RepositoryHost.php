<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Enums\Icon;

/**
 * A repository at a service that has a page for it.
 */
final class RepositoryHost extends JournalDto
{
    /**
     * @param  string  $name  what the service is called
     * @param  Icon  $icon
     * @param  string  $repository  as it is written there, without the address of the service
     * @param  string  $href  its page
     */
    public function __construct(
        public readonly string $name,
        public readonly Icon $icon,
        public readonly string $repository,
        public readonly string $href,
    ) {}
}
