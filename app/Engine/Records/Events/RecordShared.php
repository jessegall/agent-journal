<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Records\Dto\Audience;

/**
 * A record was shared.
 */
final readonly class RecordShared implements RecordShareEvent
{
    /**
     * @var list<string>
     */
    public array $audiences;

    public function __construct(
        public string $shareId,
        public string $record,
        public string $sharerId,
        public Audience $audience,
    ) {
        $this->audiences = [$audience->toText()];
    }
}
