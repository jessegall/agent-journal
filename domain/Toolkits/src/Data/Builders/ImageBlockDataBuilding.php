<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Data\ImageBlockData;
use Spatie\LaravelData\Optional;

/**
 * Builds a ImageBlockData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ImageBlockDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'key',
        'version',
        'name',
        'commands',
    ];

    /**
     * The builder with the key set.
     *
     * @param  string  $key
     * @return self
     */
    public function key(string $key): self
    {
        return $this->with('key', $key);
    }

    /**
     * The builder with the version set.
     *
     * @param  int  $version
     * @return self
     */
    public function version(int $version): self
    {
        return $this->with('version', $version);
    }

    /**
     * The builder with the name set.
     *
     * @param  string  $name
     * @return self
     */
    public function name(string $name): self
    {
        return $this->with('name', $name);
    }

    /**
     * The builder with the commands set.
     *
     * @param  array<mixed>  $commands
     * @return self
     */
    public function commands(array $commands): self
    {
        return $this->with('commands', $commands);
    }

    /**
     * The builder with the is clashing set.
     *
     * @param  bool  $isClashing
     * @return self
     */
    public function isClashing(bool $isClashing): self
    {
        return $this->with('isClashing', $isClashing);
    }

    /**
     * The builder with the is busy set.
     *
     * @param  bool  $isBusy
     * @return self
     */
    public function isBusy(bool $isBusy): self
    {
        return $this->with('isBusy', $isBusy);
    }

    /**
     * The builder with the mark set.
     *
     * @param  (ReaderStateData | Optional)  $mark
     * @return self
     */
    public function mark(ReaderStateData|Optional $mark): self
    {
        return $this->with('mark', $mark);
    }

    /**
     * The builder with the newer version set.
     *
     * @param  (int | Optional)  $newerVersion
     * @return self
     */
    public function newerVersion(int|Optional $newerVersion): self
    {
        return $this->with('newerVersion', $newerVersion);
    }

    /**
     * The builder with the href set.
     *
     * @param  Option<string>|string  $href
     * @return self
     */
    public function href(mixed $href): self
    {
        return $this->with('href', $href);
    }

    /**
     * The builder with the note set.
     *
     * @param  Option<string>|string  $note
     * @return self
     */
    public function note(mixed $note): self
    {
        return $this->with('note', $note);
    }

    /**
     * The ImageBlockData of the values set; refused while a required value is missing.
     *
     * @return ImageBlockData
     *
     * @throws BuildIncomplete
     */
    public function build(): ImageBlockData
    {
        return $this->built(ImageBlockData::class, self::REQUIRED);
    }
}
