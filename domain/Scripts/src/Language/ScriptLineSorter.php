<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

/**
 * Collects the pieces of a script and gives them back in the order of a script, with its blank lines.
 */
final class ScriptLineSorter
{
    /**
     * @var list<string>
     */
    private array $imports = [];

    /**
     * @var list<string>
     */
    private array $globalScopes = [];

    /**
     * @var list<string>
     */
    private array $stores = [];

    /**
     * @var list<list<string>>
     */
    private array $blocks = [];

    /**
     * @var list<string>
     */
    private array $localScope = [];

    /**
     * Adds a piece where it belongs; a local scope waits for the block under it.
     */
    public function add(ScriptPiece $piece): void
    {
        match ($piece->type) {
            ScriptPieceType::Import => $this->imports = [
                ...$this->imports,
                ...$piece->lines,
            ],
            ScriptPieceType::GlobalScope => $this->globalScopes = [
                ...$this->globalScopes,
                ...$piece->lines,
            ],
            ScriptPieceType::Store => $this->stores = [
                ...$this->stores,
                ...$piece->lines,
            ],
            ScriptPieceType::LocalScope => $this->localScope = [
                ...$this->localScope,
                ...$piece->lines,
            ],
            ScriptPieceType::Block, ScriptPieceType::Other => $this->addBlock($piece->lines),
        };
    }

    /**
     * The script: each part with one blank line between them and between two blocks.
     */
    public function text(): string
    {
        $sections = array_filter([
            $this->imports,
            $this->globalScopes,
            $this->stores,
            ...$this->blocks,
            $this->localScope,
        ]);

        $texts = array_map(static fn (array $lines): string => implode("\n", $lines), $sections);

        return implode("\n\n", $texts)."\n";
    }

    /**
     * Adds a block with the local scope that stood above it.
     *
     * @param  list<string>  $lines
     * @return void
     */
    private function addBlock(array $lines): void
    {
        $this->blocks[] = [
            ...$this->localScope,
            ...$lines,
        ];

        $this->localScope = [];
    }
}
