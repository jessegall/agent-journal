<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Publishing\Contracts;
use App\Engine\Publishing\Enums\PublicationMode;
use Override;

/**
 * A file of text the journal gives an agent at one destination.
 */
final class AgentFile extends JournalDto implements Contracts\AgentFile
{
    private function __construct(
        public readonly PublicationPath $path,
        public readonly string $text,
        public readonly PublicationMode $mode,
    ) {}

    /**
     * The text at the destination, published by the journal on its own unless another mode is named.
     */
    public static function of(
        PublicationPath $path,
        string $text,
        PublicationMode $mode = PublicationMode::Automatically,
    ): self {
        return new self($path, $text, $mode);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function destination(): PublicationPath
    {
        return $this->path;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contents(): string
    {
        return $this->text;
    }
}
