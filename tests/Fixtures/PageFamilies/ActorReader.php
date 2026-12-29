<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Pages\Contracts\PageReader;
use Illuminate\Contracts\Auth\Guard;
use Override;

/**
 * Gives the actor selected when the reader is made.
 *
 * @implements PageReader<string>
 */
final readonly class ActorReader implements PageReader
{
    private string $actorId;

    public function __construct(Guard $guard)
    {
        $this->actorId = (string) $guard->id();
    }

    #[Override]
    public function read(): string
    {
        return $this->actorId;
    }

    #[Override]
    public function reloadSignals(): array
    {
        return [];
    }
}
