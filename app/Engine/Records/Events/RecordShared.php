<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Options\Option;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Enums\AudienceType;

/**
 * A record was shared.
 */
final readonly class RecordShared implements RecordShareEvent
{
    /**
     * @var list<string>
     */
    public array $audiences;

    /**
     * The actor it was shared with; none when it was shared with a project.
     *
     * @var Option<string>
     */
    public Option $audienceActorId;

    public function __construct(
        public string $shareId,
        public string $record,
        public string $sharerId,
        public Audience $audience,
    ) {
        $this->audiences = [$audience->toText()];

        $this->audienceActorId = Option::when(
            $audience->type->is(AudienceType::Actor),
            static fn (): string => $audience->id,
        );
    }
}
