<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use Domain\Toolkits\Contracts\ToolkitChoiceSource;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which images use the entries of the catalogue, and which image the running domains picked for their records.
 */
#[Scoped]
final readonly class ToolkitChoiceReader
{
    private const int IMAGES_LIMIT = 20;

    public function __construct(private Journal $journal, private AccountProviderRegistry $providers) {}

    /**
     * How many images use each of the entries, by key.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    public function countsOf(array $keys): array
    {
        $counts = array_fill_keys($keys, 0);

        foreach (ToolkitImage::query()->usingAnyKey($keys)->get() as $image) {
            $held = [...$image->toolkits, ...$image->live_keys];

            foreach (array_intersect($keys, array_unique($held)) as $key) {
                $counts[$key]++;
            }
        }

        return $counts;
    }

    /**
     * Whether any image uses the entry.
     */
    public function isInUse(string $key): bool
    {
        return $this->countsOf([$key])[$key] > 0;
    }

    /**
     * The names of the first images that use the entry, at most the limit.
     *
     * @param  string  $key
     * @param  int  $limit
     * @return list<string>
     */
    public function usersOf(string $key, int $limit): array
    {
        return ToolkitImage::query()->usingKey($key)->orderedByName()->take($limit)->pluck('name')->values()->all();
    }

    /**
     * The first images that use the entry and the total number using it.
     */
    public function imageSectionOf(string $key): ReaderSectionData
    {
        $using = ToolkitImage::query()->usingKey($key);
        $images = $using->clone()->orderedByName()->limit(self::IMAGES_LIMIT)->get(['id', 'name', 'status']);
        $lines = [];

        foreach ($images as $image) {
            $lines[] = ReaderLineData::from([
                'text' => $image->name,
                'note' => $image->status->label(),
                'href' => route('toolkits.images.show', $image->id),
            ]);
        }

        $shown = count($lines);
        $total = $this->totalImages($shown, $using);

        if ($total > $shown) {
            $remaining = $total - $shown;
            $text = trans_choice('toolkits.reader.images_more', $remaining);

            $lines[] = ReaderLineData::from(['text' => $text]);
        }

        return ReaderSectionData::withTotal(__('toolkits.reader.images'), $lines, $total);
    }

    /**
     * The image the agent was started on; else the one its record picked, from the first source that has one.
     *
     * @param  string  $actorId
     * @return Option<ToolkitImage>
     */
    public function imageOfActor(string $actorId): Option
    {
        $chosen = ToolkitImage::query()->chosenFor($actorId)->option();

        if ($chosen->isDefined()) {
            return $chosen;
        }

        foreach ($this->sources() as $source) {
            $imageId = $source->imageOfActor($actorId);

            if ($imageId->isDefined()) {
                return ToolkitImage::query()->whereKey($imageId->get())->option();
            }
        }

        return new None();
    }

    /**
     * The names of the records that picked the image, of every source.
     *
     * @param  string  $imageId
     * @return list<string>
     */
    public function usersOfImage(string $imageId): array
    {
        return $this->usersOfImages([$imageId])[$imageId];
    }

    /**
     * The names of the records that picked each of the images, by the id of the image.
     *
     * @param  list<string>  $imageIds
     * @return array<string, list<string>>
     */
    public function usersOfImages(array $imageIds): array
    {
        $names = array_fill_keys($imageIds, []);

        foreach ($this->sources() as $source) {
            foreach ($source->usersOfImages($imageIds) as $imageId => $users) {
                $names[$imageId] = [...$names[$imageId], ...$users];
            }
        }

        return $names;
    }

    /**
     * The keys of the drivers the image is built on.
     *
     * @param  string  $imageId
     * @return list<string>
     */
    public function driversOfImage(string $imageId): array
    {
        return $this->driversOfImages([$imageId])[$imageId];
    }

    /**
     * The keys of the drivers each of the images is built on, by its id: those the records that picked it run on, of
     * every source, each once; every driver while none picked it.
     *
     * @param  list<string>  $imageIds
     * @return array<string, list<string>>
     */
    public function driversOfImages(array $imageIds): array
    {
        $drivers = array_fill_keys($imageIds, []);

        foreach ($this->sources() as $source) {
            foreach ($source->driversOfImages($imageIds) as $imageId => $keys) {
                $drivers[$imageId] = [...$drivers[$imageId], ...$keys];
            }
        }

        $every = array_map(static fn (AccountProvider $provider): string => $provider->key(), $this->providers->all());

        foreach ($drivers as $imageId => $keys) {
            $drivers[$imageId] = $keys === [] ? $every : array_values(array_unique($keys));
        }

        return $drivers;
    }

    /**
     * The sources the running domains give.
     *
     * @return list<ToolkitChoiceSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(ToolkitChoiceSource::class)->make();
    }

    /**
     * How many images use the toolkit.
     *
     * @param  int  $shown
     * @param  ModelQuery<ToolkitImage>  $using
     * @return int
     */
    private function totalImages(int $shown, ModelQuery $using): int
    {
        if ($shown !== self::IMAGES_LIMIT) {
            return $shown;
        }

        return max($shown, $using->count());
    }
}
