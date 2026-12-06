<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use PhpParser\Node;
use Tests\Support\ScanCache\Exceptions\ParseFailed;

/**
 * One PHP file's code and its tree, with every name resolved and every node linked to its parent, as ParsedTreeCache made
 * it once; the tree is read only when a scan first asks for it.
 */
final class ParsedFile
{
    /**
     * The file's tree, every name resolved and every node linked to its parent.
     *
     * @var list<Node>
     */
    public array $statements {
        get => $this->tree ??= ParsedTreeCache::of($this->path, $this->code);
    }

    /**
     * @var list<Node>|null
     */
    private array|null $tree = null;

    private function __construct(
        public readonly string $path,
        public readonly string $code,
    ) {}

    public static function fromPath(string $path): self
    {
        $code = file_get_contents($path);

        if ($code === false) {
            throw ParseFailed::unreadable($path);
        }

        return self::fromCode($path, $code);
    }

    public static function fromCode(string $path, string $code): self
    {
        return new self($path, $code);
    }
}
