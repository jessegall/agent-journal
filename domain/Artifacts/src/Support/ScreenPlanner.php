<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Dom\HTMLDocument;
use Domain\Artifacts\Data\ArtifactIndexData;
use Domain\Artifacts\Data\ArtifactScreenData;
use Domain\Artifacts\Dto\HeldFile;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Still\ScreenList;
use Domain\Artifacts\System\SystemScreens;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Str;

/**
 * Reads which screens a new version has, from the index it will hold.
 */
final readonly class ScreenPlanner
{
    private const string INDEX = 'artifact.json';

    /**
     * The most bytes of a file whose links are read, as reading a larger one takes too much memory.
     */
    private const int LINKS_READ_LIMIT = 2 * 1024 * 1024;

    public function __construct(
        private ArtifactDisk $disk,
        private SystemScreens $systems,
        private Gate $gate,
        private CurrentActor $current,
    ) {}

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

        $this->assertLinksLead($screens, $kept, $sent);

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
     * Refuses a link to a screen the index does not name or to an artifact the writer may not see, in a screen or a part.
     *
     * @param  list<ArtifactScreenData>  $screens
     * @param  array<string, string>  $digests  the digest of each file of the version, by its name
     * @param  array<string, HeldFile>  $sent  the files sent with this version, by their names
     * @return void
     */
    private function assertLinksLead(array $screens, array $digests, array $sent): void
    {
        $names = array_column($screens, 'name');
        $sources = array_map(static fn (string $name): string => "screens/{$name}.html", $names);
        $parts = array_filter(array_keys($digests), self::isPart(...));
        $artifacts = [];

        foreach ([...$sources, ...$parts] as $path) {
            if (! isset($digests[$path])) {
                continue;
            }

            $html = Option::fromArraysValue($sent, $path)
                ->map($this->disk->readHeld(...))
                ->getOrCall(fn (): string => $this->disk->read($digests[$path]));

            foreach ($this->linksOf($html, ScreenList::SCREEN_LINK) as $linked) {
                if (! in_array($linked, $names, true)) {
                    throw ArtifactRefused::linkToNoScreen($path, $linked, $names);
                }
            }

            foreach ($this->linksOf($html, ScreenList::ARTIFACT_LINK) as $linked) {
                $artifacts[$linked] = $path;
            }
        }

        $this->assertArtifactsSeen($artifacts);
    }

    /**
     * Refuses a link to an artifact the writer may not see.
     *
     * @param  array<string, string>  $links  the file each link stands in, by what stands behind `artifact:`
     * @return void
     */
    private function assertArtifactsSeen(array $links): void
    {
        if (count($links) > ArtifactLimits::LINKED_ARTIFACT_LIMIT) {
            throw ArtifactRefused::tooManyArtifactLinks(ArtifactLimits::LINKED_ARTIFACT_LIMIT);
        }

        $ids = array_map(Str::before(?, '/'), array_keys($links));
        $found = Artifact::query()->whereKey($ids)->get()->keyBy('id');
        $gate = $this->gate->forUser($this->current->actor());

        foreach ($links as $link => $path) {
            $artifact = $found->get(Str::before($link, '/'));

            if ($artifact === null || ! $gate->allows(Authorize::Read, $artifact)) {
                throw ArtifactRefused::linkToNoArtifact($path, $link);
            }
        }
    }

    /**
     * What stands behind the start of each link of the file that begins so.
     *
     * @param  string  $html
     * @param  string  $start
     * @return list<string>
     */
    private function linksOf(string $html, string $start): array
    {
        if (strlen($html) > self::LINKS_READ_LIMIT || ! str_contains($html, $start)) {
            return [];
        }

        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
        $linked = [];

        foreach ($document->getElementsByTagName('a') as $link) {
            $address = (string) $link->getAttribute('href');

            if (str_starts_with($address, $start)) {
                $linked[] = substr($address, strlen($start));
            }
        }

        return $linked;
    }

    /**
     * Whether the file is a part of a screen.
     */
    private static function isPart(string $path): bool
    {
        return str_starts_with($path, 'parts/');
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
