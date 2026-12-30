<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Data\ArtifactIndexData;
use Domain\Artifacts\Data\ArtifactScreenData;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\System\SystemScreens;

/**
 * Reads which screens a new version has, from the index it will hold.
 */
final readonly class ScreenPlanner
{
    private const string INDEX = 'artifact.json';

    public function __construct(private ArtifactDisk $disk, private SystemScreens $systems) {}

    /**
     * A plan for each screen of the files of the version before with those given and removed; refused when the index or
     * a screen it names is not there.
     *
     * @param  ArtifactResource  $artifact
     * @param  array<string, string>  $digests  the digest of each file of the version before, by its name
     * @param  list<HeldUpload>  $files
     * @param  list<string>  $removed
     * @param  Option<string>  $systemTie
     * @return list<ScreenPlan>
     */
    public function plan(
        ArtifactResource $artifact,
        array $digests,
        array $files,
        array $removed,
        Option $systemTie = new None(),
    ): array {
        $sent = [];
        $uploads = [];

        $written = $digests;

        foreach ($files as $file) {
            $written[$file->path] = $file->held->digest;

            $sent[$file->path] = $file->held;

            $uploads[$file->path] = $file;
        }

        $kept = array_diff_key($written, array_flip($removed));

        if ($artifact->type->is(ArtifactType::System)) {
            return $this->systems->plan($kept, $uploads);
        }

        $index = $kept[self::INDEX] ?? throw ArtifactRefused::index();

        $json = Option::fromArraysValue($sent, self::INDEX)
            ->map($this->disk->readHeld(...))
            ->getOrCall(fn (): string => $this->disk->read($index));

        $screens = ArtifactIndexData::read($json, $artifact->type)->screens;
        $shared = $this->sharedBy($kept);

        if ($systemTie->isDefined()) {
            $shared['journal-system'] = $systemTie->get();
        }

        return array_map(
            $this->planOf(
                ?,
                ?,
                $kept,
                $shared,
            ),
            $screens,
            array_keys($screens),
        );
    }

    /**
     * The digests of what every screen is made of beside its own file: the style, each part and each font.
     *
     * @param  array<string, string>  $digests
     * @return array<string, string>
     */
    private function sharedBy(array $digests): array
    {
        $shared = array_filter($digests, self::isShared(...), ARRAY_FILTER_USE_KEY);

        ksort($shared);

        return $shared;
    }

    /**
     * @param  ArtifactScreenData  $screen
     * @param  int  $position
     * @param  array<string, string>  $digests
     * @param  array<string, string>  $shared
     * @return ScreenPlan
     */
    private function planOf(ArtifactScreenData $screen, int $position, array $digests, array $shared): ScreenPlan
    {
        $own = $digests["screens/{$screen->name}.html"] ?? throw ArtifactRefused::screenMissing($screen->name);
        $source = json_encode([$own, $shared, $screen->width, $screen->height], JSON_THROW_ON_ERROR);

        return new ScreenPlan(
            $screen->name,
            $screen->title,
            $screen->width,
            $screen->height,
            $position,
            hash('sha256', $source),
        );
    }

    /**
     * Whether the file is a style, part or font that screens share.
     */
    private static function isShared(string $name): bool
    {
        return ArtifactFileType::ofName($name)->filter(static fn (ArtifactFileType $type): bool => in_array(
            $type,
            [ArtifactFileType::Style, ArtifactFileType::Part, ArtifactFileType::Font],
            true,
        ))->isDefined();
    }
}
