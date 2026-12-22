<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\PluginSourceType;

/**
 * One plugin a list names: its key and version, and the exact commit of its repository with the tag or branch that
 * points at it. It only says where a release is; staging it goes through the same review as any other source.
 */
final class PluginListEntryData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $version,
        public readonly string $repository,
        public readonly string $revision,
        public readonly string $commit,
    ) {}

    /**
     * The Git source a release of the entry is staged from.
     */
    public function source(): StagePluginReleaseData
    {
        return StagePluginReleaseData::new(PluginSourceType::Git, $this->repository, $this->revision, $this->commit);
    }
}
