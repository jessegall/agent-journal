<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Where the agents' Docker finds files: a volume by its name, a folder of its machine by its path, or a folder inside
 * another one, which Docker looks up itself as agents can write in the outer one.
 */
final class MountSource extends JournalDto
{
    /**
     * @param  string  $name  the volume or the folder
     * @param  Option<string>  $innerFolder  the folder inside it that holds the files; none for all of it
     */
    private function __construct(
        public readonly string $name,
        public readonly Option $innerFolder = new None(),
    ) {}

    /**
     * The whole volume of the name, or the whole folder at the path.
     */
    public static function of(string $name): self
    {
        return new self($name);
    }

    /**
     * The folder inside this source.
     */
    public function folder(string $path): self
    {
        $innerFolder = $this->innerFolder->map(
            static fn (string $outer): string => "{$outer}/{$path}",
        )->getOrElse($path);

        return new self($this->name, new Some($innerFolder));
    }

    /**
     * The files seen at the path in a container, read only or writable.
     */
    public function mountAt(string $target, bool $isReadOnly): Mount
    {
        return $this->innerFolder
            ->map($this->innerMountAt(?, $target, $isReadOnly))
            ->getOrCall(fn (): Mount => Mount::at($this->name, $target, $isReadOnly));
    }

    /**
     * The files seen read only at the path in a container.
     */
    public function readOnlyAt(string $target): Mount
    {
        return $this->mountAt($target, true);
    }

    /**
     * The inner folder of the volume or of the folder of the machine, seen at the path.
     */
    private function innerMountAt(string $folder, string $target, bool $isReadOnly): Mount
    {
        if (str_starts_with($this->name, '/')) {
            return Mount::innerFolder($this->name, $folder, $target, $isReadOnly);
        }

        return Mount::volumeFolder($this->name, $folder, $target, $isReadOnly);
    }
}
