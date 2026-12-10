<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos\Support;

/** The script and owner whose current editor is requested. 
 * @deprecated
 */
final readonly class EditorSource
{
    public function __construct(public string $key, public string $ownerId) {}
}
