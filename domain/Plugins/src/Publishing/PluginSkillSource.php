<?php

declare(strict_types=1);

namespace Domain\Plugins\Publishing;

use App\Engine\Publishing\Contracts\YieldingFileSource;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginPackage;
use Domain\Projects\Contracts\WorkingProjectReader;
use Generator;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Gives an agent the skills of the plugins switched on for the project and checkout it works in now, from the exact
 * copy the owner approved; nothing while it works in no project or checkout, or when the copy changed. A skill of
 * the same name the agent already gets keeps its place.
 */
final readonly class PluginSkillSource implements YieldingFileSource
{
    /**
     * The folder of the packages the journal ships, one folder per key.
     */
    public const string PACKAGES_FOLDER = __DIR__.'/../../resources/packages';

    public function __construct(private WorkingProjectReader $working, private Filesystem $disk) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): Generator
    {
        $actorId = $request->actor->actorId();

        foreach ($this->working->projectOf($actorId) as $projectId) {
            foreach ($this->working->checkoutOf($actorId) as $checkoutId) {
                yield from $this->skillsFor($projectId, $checkoutId);
            }
        }
    }

    /**
     * The skills of every plugin on for the project in that checkout.
     *
     * @return Generator<AgentFile>
     */
    private function skillsFor(string $projectId, string $checkoutId): Generator
    {
        $choices = ProjectPlugin::queryUnder(Plugin::query())
            ->where('project_id', $projectId)
            ->where('checkout_id', $checkoutId)
            ->where('state', ProjectPluginState::On)
            ->with(['release', 'root'])
            ->get();

        foreach ($choices as $choice) {
            $release = $choice->release;
            $key = $choice->root->key;
            $folder = self::PACKAGES_FOLDER.'/'.$key;

            $isUsable = $release->approved_at !== null && $release->revoked_at === null;

            if (! $isUsable || ! $this->disk->isDirectory($folder)) {
                continue;
            }

            $package = PluginPackage::of($folder, $this->disk);

            if (! hash_equals($release->digest, $package->digest($this->disk))) {
                continue;
            }

            foreach ($package->files as $path) {
                if (str_starts_with($path, 'skills/')) {
                    $target = PublicationPath::of(PublicationRoot::DriverHome, "skills/{$key}/SKILL.md");

                    $text = (string) $this->disk->get("{$folder}/{$path}");

                    yield AgentFile::of($target, $text, PublicationMode::Automatically);
                }
            }
        }
    }
}
