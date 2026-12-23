<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

use App\Engine\Records\RecordReference;

/**
 * A record a text may name, with what it holds in the column it is recognised by.
 */
final readonly class MentionCandidate
{
    public function __construct(public RecordReference $record, public string $value) {}
}
