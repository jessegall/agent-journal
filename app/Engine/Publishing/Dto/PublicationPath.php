<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\Exceptions\PublicationRefused;

/**
 * Where a file the journal gives an agent goes: one of its roots and a relative path below it that stays there.
 */
final class PublicationPath extends JournalDto
{
    /**
     * The refused names.
     */
    private const array REFUSED_NAMES = [
        '..',
        '.git',
        '.journal',
        '.credentials.json',
        'auth.json',
    ];

    private function __construct(
        public readonly PublicationRoot $root,
        public readonly string $relative,
    ) {}

    /**
     * The path below the root; refused when it is absolute, leaves the root, or names Git's folder, the journal's folder or
     * a login file.
     */
    public static function of(PublicationRoot $root, string $relative): self
    {
        $names = explode('/', $relative);
        $refused = array_intersect($names, self::REFUSED_NAMES);
        $isAbsolute = str_starts_with($relative, '/') || str_starts_with($relative, '~') || str_contains($relative, '\\');

        $isRefused = $isAbsolute || $relative === '' || $refused !== [] || in_array('', $names, true);

        if ($isRefused) {
            throw PublicationRefused::path($relative);
        }

        return new self($root, $relative);
    }

    /**
     * The path a version lists by its key, its root first.
     */
    public static function fromKey(string $key): self
    {
        [$root, $relative] = explode('/', $key, 2);

        return self::of(PublicationRoot::from($root), $relative);
    }

    /**
     * The path as the version lists it, its root first.
     */
    public function key(): string
    {
        return "{$this->root->value}/{$this->relative}";
    }
}
