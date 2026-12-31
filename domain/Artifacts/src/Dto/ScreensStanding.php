<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Data\JournalDto;
use Domain\Artifacts\Models\ArtifactScreen;

/**
 * Where the screens of a version of an artifact stand.
 */
final class ScreensStanding extends JournalDto
{
    /**
     * @param  int  $number  the number of the artifact
     * @param  int  $version
     * @param  bool  $isPending  whether a screen is still to be made
     * @param  list<ArtifactScreen>  $broken  the screens that are not shown
     * @param  list<ArtifactScreen>  $short  the screens that do not show all they hold
     */
    public function __construct(
        public readonly int $number,
        public readonly int $version,
        public readonly bool $isPending,
        public readonly array $broken,
        public readonly array $short,
    ) {}

    /**
     * Whether no screen is missing and none is still to be made.
     */
    public function isAllShown(): bool
    {
        return ! $this->isPending && $this->broken === [];
    }

    /**
     * Whether screens are known to be missing, with none still to be made.
     */
    public function isBroken(): bool
    {
        return ! $this->isPending && $this->broken !== [];
    }

    /**
     * The names of the screens that are not shown.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return array_map(static fn (ArtifactScreen $screen): string => $screen->name, $this->broken);
    }
}
