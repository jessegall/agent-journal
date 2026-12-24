<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The actor shown beside a recorded request.
 */
#[TypeScript]
final class RequestActorData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $kind,
        public readonly string $href,
    ) {}
}
