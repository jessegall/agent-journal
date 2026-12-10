<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos\Support;

/**
 * The document a caller asks for, by the text that refers to it: its number or its id.
 *
 * @deprecated
 */
final readonly class DocumentReferenceSelection
{
    public function __construct(public string $reference) {}
}
