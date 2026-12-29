<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;

/**
 * A text as it was signed and its signature in base64. It is sent as it is kept and never written anew.
 */
final class SignedText extends JournalDto
{
    public function __construct(
        public readonly string $text,
        public readonly string $signature,
    ) {}

    /**
     * The body of a request that carries nothing: the signature and the text, each with a line end.
     */
    public function body(): string
    {
        return "{$this->signature}\n{$this->text}\n";
    }

    /**
     * The body of a request that carries these bytes after its text.
     */
    public function bodyCarrying(string $carried): string
    {
        return $this->body().$carried;
    }
}
