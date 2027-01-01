<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Contracts\ImageKeyCalculator;
use App\Engine\Sessions\Dto\ImageDefinition;
use App\Engine\Sessions\Dto\SourceImage;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Dto\BuildWork;
use Illuminate\Support\Collection;

/**
 * Renders install steps and the final assembly into image plans: a step from its reviewed recipe with its release files
 * fetched into the build folder only when it is built, and the assembly from the driver's image and the steps' folders.
 */
final readonly class InstallStepRenderer
{
    public function __construct(
        private StepRecipeReader $recipes,
        private ToolkitImageBuilder $builder,
        private ImageKeyCalculator $keys,
        private ReleaseFileDownloader $downloads,
    ) {}

    /**
     * The plan of one install step on the platform.
     */
    public function plan(FrozenEntryData $step, string $platform): ImageDefinition
    {
        $recipe = $this->recipes->recipeOf($step);
        $prefix = "/opt/programs/{$step->reference->key}";

        $key = $this->keys->keyOf('step', [
            'platform' => $platform,
            'recipe' => $step->recipeDigest(),
            'base' => 'scratch',
            'prefix' => $prefix,
            'files' => [],
            'prerequisites' => [],
        ]);

        $tag = "journal-toolkit-step:{$step->reference->key}";
        $image = $this->builder->installImage($tag, $recipe->dockerfile, $recipe->reviewedFiles);

        return ImageDefinition::of($key, $tag, $prefix, [], $image);
    }

    /**
     * Fetches the step's release files on the platform into the plan's build folder.
     */
    public function prepare(FrozenEntryData $step, string $platform, ImageDefinition $plan): void
    {
        foreach ($this->recipes->recipeOf($step)->releaseFilesFor($platform) as $file) {
            $this->downloads->fetch($file, $plan->recipe->contextFolder());
        }
    }

    /**
     * The plan of the agent image: the driver's image with the Dockerfile lines run, the steps' folders copied in and the
     * offered programs linked onto the PATH.
     *
     * @param  string  $name  what it is a build of
     * @param  SourceImage  $provider
     * @param  list<SourceImage>  $sources
     * @param  BuildWork  $work
     * @return ImageDefinition
     */
    public function assembly(string $name, SourceImage $provider, array $sources, BuildWork $work): ImageDefinition
    {
        $steps = Collection::make($sources)->map(self::keyedSource(...))->sortBy('key', SORT_STRING)->values();

        $lines = $work->lines();

        $key = $this->keys->keyOf('final', [
            'provider' => $provider->digest,
            'steps' => $steps->all(),
            'lines' => $lines,
            'exports' => $work->exports,
        ]);

        $image = $this->builder->assembledImage(
            'journal-toolkit-image',
            $provider,
            $sources,
            $work->exports,
            $work->baseCommands,
            $lines,
        );

        return ImageDefinition::of($key, $name, '/', [$provider, ...$sources], $image);
    }

    /**
     * The plan of the built image with the provider image's protected paths laid over it.
     *
     * @param  string  $name
     * @param  SourceImage  $provider
     * @param  SourceImage  $built
     * @param  list<string>  $paths
     * @return ImageDefinition
     */
    public function sealing(string $name, SourceImage $provider, SourceImage $built, array $paths): ImageDefinition
    {
        $key = $this->keys->keyOf('sealed', [
            'provider' => $provider->digest,
            'built' => $built->digest,
            'paths' => $paths,
        ]);

        $image = $this->builder->sealedImage('journal-toolkit-sealed', $provider, $built, $paths);

        return ImageDefinition::of($key, $name, '/', [$provider, $built], $image);
    }

    /**
     * An installed step as the final key names it: its own key, its image and its folder.
     *
     * @param  SourceImage  $source
     * @return array{key: string, id: string, prefix: string}
     */
    private static function keyedSource(SourceImage $source): array
    {
        return [
            'key' => $source->key,
            'id' => $source->digest,
            'prefix' => $source->folder,
        ];
    }
}
