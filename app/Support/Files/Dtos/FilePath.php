<?php

declare(strict_types=1);

namespace App\Support\Files\Dtos;

use App\Skills\Navigation\Exceptions\FilePathInvalid;
use App\Support\Files\Enums\RootFolder;
use Spatie\LaravelData\Dto;

/**
 * A root folder and a path inside it, the only path the file funnel accepts; two paths naming the same file are equal.
 */
final class FilePath extends Dto
{
    private function __construct(public readonly RootFolder $rootFolder, public readonly string $relative) {}

    public static function in(RootFolder $rootFolder, string $relative): self
    {
        if (str_contains($relative, "\0")) {
            throw FilePathInvalid::nulByte();
        }

        $segments = explode('/', $relative);

        if (str_starts_with($relative, '/') || in_array('..', $segments, true)) {
            throw FilePathInvalid::escapesItsRoot($relative);
        }

        $named = array_filter($segments, fn (string $segment) => $segment !== '' && $segment !== '.');

        return new self($rootFolder, implode('/', $named));
    }

    public function child(string $name): self
    {
        if (str_starts_with($name, '/')) {
            throw FilePathInvalid::escapesItsRoot($name);
        }

        return self::in($this->rootFolder, $this->relative === '' ? $name : "{$this->relative}/{$name}");
    }

    /**
     * The folder this path lies in; the root of a root folder has none inside it.
     */
    public function parent(): self
    {
        if ($this->relative === '') {
            throw FilePathInvalid::escapesItsRoot('..');
        }

        $folder = dirname($this->relative);

        return new self($this->rootFolder, $folder === '.' ? '' : $folder);
    }

    /**
     * The last name of the path, as a folder lists it.
     */
    public function name(): string
    {
        return basename($this->relative);
    }

    /**
     * The path as a message names it: the relative path and its root folder, never the folder on the host.
     */
    public function label(): string
    {
        return "{$this->relative} in the root folder {$this->rootFolder->value}";
    }
}
