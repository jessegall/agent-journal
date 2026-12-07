<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverConstructors;

use App\Support\Resolver\Attributes\Bind;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

/**
 * A handler whose resolver property has a longer name than the format writes, behind a bare bind.
 */
final readonly class UnformattedBindHandler
{
    public function __construct(
        #[Bind]
        private NoteRecordResolver $noteRecord,
    ) {}

    public function handle(): void
    {
        $this->noteRecord->resolve();
    }
}
