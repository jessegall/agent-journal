<?php

declare(strict_types=1);

namespace Domain\Documents\Support\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * What an agent's open draft begins with: the draft, its document's number and the draft's version.
 *
 * @deprecated
 */
final readonly class DocumentEditStart implements StartPayload
{
    public function __construct(public string $draftId, public int $number, public int $version) {}
}
