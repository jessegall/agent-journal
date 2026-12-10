<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverConstructors;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

/**
 * A handler whose constructor mixes its resolver with its dependency and has no dividers.
 */
final readonly class UnformattedMemoHandler
{
    public function __construct(
        private string $title,
        #[Lock]
        #[Bind]
        private NoteRecordResolver $note,
    ) {}

    public function handle(): string
    {
        $this->note->resolve();

        return $this->title;
    }
}
