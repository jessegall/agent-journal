<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Contracts\CleanableDocker;
use Override;
use Tests\Drivers\SeenDocker;

/**
 * Notes each call before the made-up Docker answers it.
 */
final readonly class RecordingDocker implements CleanableDocker
{
    public function __construct(
        private RecordingSocketDockers $record,
        private SeenDocker $docker,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function images(): array
    {
        $this->record->calls[] = 'images';

        return $this->docker->images();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containers(): array
    {
        $this->record->calls[] = 'containers';

        return $this->docker->containers();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeImageTag(string $tag): void
    {
        $this->record->calls[] = 'remove';

        $this->docker->removeImageTag($tag);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pruneBuildCache(int $keepBytes): int
    {
        $this->record->calls[] = 'prune';

        return $this->docker->pruneBuildCache($keepBytes);
    }
}
