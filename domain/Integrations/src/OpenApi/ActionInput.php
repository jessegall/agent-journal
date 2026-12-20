<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Data\ActionFieldData;
use Domain\Integrations\Enums\BodyFormat;

/**
 * Everything an action takes, and how the body of its request is written.
 */
final class ActionInput extends JournalDto
{
    /**
     * @param  list<ActionFieldData>  $fields
     * @param  BodyFormat  $format
     */
    public function __construct(
        public readonly array $fields,
        public readonly BodyFormat $format,
    ) {}
}
