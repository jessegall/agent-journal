<?php

declare(strict_types=1);

namespace Domain\Plugins\Publishing;

use App\Engine\Publishing\Contracts\YieldingFileSource;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginPackage;
use Domain\Plugins\Support\PluginReleaseDisk;
use Domain\Plugins\Support\WorkingFolderReader;
use Generator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;

/**
 * Gives an agent the skills of the plugins switched on for the project and checkout it works in now, from the exact
 * copy the owner approved as it was kept when staged; nothing while it works in no project or checkout, or when the
 * copy changed. An agent that reviews a check gets those of its plugin. A skill of the same name the agent already gets keeps its place.
 */
final readonly class PluginSkillSource implements YieldingFileSource
{
    public function __construct(
        private WorkingFolderReader $workingFolders,
        private PluginReleaseDisk $releases,
        private Filesystem $disk,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): Generator
    {
        $actorId = $request->actor->actorId();

        foreach ($this->workingFolders->workingFolderOf($actorId) as $workingFolder) {
            yield from $this->skillsFor($workingFolder);
        }

        foreach (PluginReview::queryUnder(Plugin::query())->openTo($actorId)->option() as $review) {
            yield from $this->skillsReviewedWith($review);
        }
    }

    /**
     * The skills of the release the check ran with; none once its agent may no longer read the check.
     *
     * @param  PluginReview  $review
     * @return Generator<AgentFile>
     */
    private function skillsReviewedWith(PluginReview $review): Generator
    {
        if ($review->isReadable()) {
            yield from $this->skillsOf($review->run->release, $review->root->key);
        }
    }

    /**
     * The skills of every plugin on for the project in that folder.
     *
     * @param  WorkingFolder  $workingFolder
     * @return Generator<AgentFile>
     */
    private function skillsFor(WorkingFolder $workingFolder): Generator
    {
        $choices = ProjectPlugin::queryUnder(Plugin::query())
            ->forWorkingFolder($workingFolder)
            ->where('state', ProjectPluginState::On)
            ->with(['release', 'root'])
            ->get();

        foreach ($choices as $choice) {
            yield from $this->skillsOf($choice->release, $choice->root->key);
        }
    }

    /**
     * The skills of the release of the plugin with the key; none when it is not approved or its copy changed.
     *
     * @param  PluginRelease  $release
     * @param  string  $key
     * @return Generator<AgentFile>
     */
    private function skillsOf(PluginRelease $release, string $key): Generator
    {
        $folder = $this->releases->folderOf($release->digest);

        if (! $release->isUsable() || ! $this->releases->holds($release->digest)) {
            return;
        }

        $package = PluginPackage::of($folder, $this->disk);

        if (! hash_equals($release->digest, $package->digest($this->disk))) {
            return;
        }

        foreach ($package->manifest->skills() as $path) {
            $name = self::folderNameOf($key, $path);
            $target = PublicationPath::of(PublicationRoot::DriverHome, "skills/{$name}/SKILL.md");

            $text = (string) $this->disk->get("{$folder}/{$path}");

            yield AgentFile::of($target, $text, PublicationMode::Automatically);
        }
    }

    /**
     * The name of the folder the skill at the path gets: the name of its file, with the plugin's key in front unless it
     * starts with it.
     */
    private static function folderNameOf(string $key, string $path): string
    {
        $name = Str::slug(basename($path, '.md'));

        if (str_starts_with("{$name}-", "{$key}-")) {
            return $name;
        }

        return "{$key}-{$name}";
    }
}
