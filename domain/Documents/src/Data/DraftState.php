<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Domain\Documents\Enums\EditingStatus;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether a document has an open draft: the viewer's own draft with its text, or the label of who holds it, with
 * the held text for a user, who may recover it.
 *
 * @deprecated
 */
#[TypeScript]
final class DraftState extends Data
{
    public function __construct(
        public readonly EditingStatus $status,
        public readonly DraftView|Optional $draft = new Optional(),
        public readonly string|Optional $holder = new Optional(),
        public readonly DraftView|Optional $held = new Optional(),
    ) {}
}
