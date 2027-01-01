<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Data\Contracts\StagedData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\StagedRelease;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\DeletePluginFiles;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Database\Connection;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * The files of a plugin, fetched and kept once before the transaction that records them.
 */
final class StagedPluginFiles implements StagedData
{
    /**
     * How long files nothing recorded stay, so another command that found them has ended.
     */
    private const int UNUSED_SECONDS_LIMIT = 3600;

    /**
     * @var Option<StagedRelease>
     */
    private Option $release;

    /**
     * Why the source was refused, thrown where the release is taken.
     *
     * @var Option<PluginRefused>
     */
    private Option $refusal;

    private bool $isNewFolder = false;

    private bool $isRecorded = false;

    /**
     * @param  PackageStager  $stager
     * @param  PluginReleaseDisk  $releases
     * @param  Filesystem  $disk
     * @param  Queue  $queue
     * @param  Connection  $database
     * @param  Closure(): Option<StagePluginReleaseData>  $source  none when there is nothing to fetch
     */
    public function __construct(
        private readonly PackageStager $stager,
        private readonly PluginReleaseDisk $releases,
        private readonly Filesystem $disk,
        private readonly Queue $queue,
        private readonly Connection $database,
        private readonly Closure $source,
    ) {
        $this->release = new None();
        $this->refusal = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stage(): void
    {
        if ($this->release->isDefined() || $this->refusal->isDefined()) {
            return;
        }

        try {
            foreach (($this->source)() as $source) {
                $this->release = new Some($this->fetch($source));
            }
        } catch (PluginRefused $refused) {
            $this->refusal = new Some($refused);
        }
    }

    /**
     * The fetched release, whose files stay once the running transaction commits.
     *
     * @return StagedRelease
     *
     * @throws PluginRefused when the source was refused
     */
    public function take(): StagedRelease
    {
        $this->stage();

        foreach ($this->refusal as $refused) {
            throw $refused;
        }

        $release = $this->release->get();

        $this->database->afterCommit($this->keepRecorded(...));

        return $release;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dropStaged(): void
    {
        if ($this->isRecorded || ! $this->isNewFolder) {
            return;
        }

        foreach ($this->release as $release) {
            $job = new DeletePluginFiles([$release->digest], [], []);

            $this->queue->later(self::UNUSED_SECONDS_LIMIT, $job);
        }
    }

    /**
     * Notes that a saved release names the files.
     */
    private function keepRecorded(): void
    {
        $this->isRecorded = true;
    }

    /**
     * Fetches and checks the source, and keeps its files under their digest.
     */
    private function fetch(StagePluginReleaseData $source): StagedRelease
    {
        $staged = $this->stager->stage($source);
        $folder = $staged->package->folder;

        try {
            $digest = $staged->package->digest($this->disk);

            $this->isNewFolder = ! $this->releases->holds($digest);

            $this->releases->keep($folder, $digest);

            return new StagedRelease($staged, $digest);
        } finally {
            $this->releases->forget($folder);
        }
    }
}
