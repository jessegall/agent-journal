<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverShapes;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Contracts\CollectionResolver;

/**
 * A handler that injects its notes by shape and reads them only by narrowing, resolving and asking.
 */
final readonly class RightlyShapedNoteHandler
{
    public function __construct(
        #[Locked]
        private NoteRecordResolver & CollectionResolver $notes,
    ) {}

    public function handle(): bool
    {
        $this->notes->removed()->resolve();

        return $this->notes->exists();
    }
}
