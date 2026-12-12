<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file's row on the Files page: its name, where it lies and its size, and where it is moved to the shared folder
 * while it is not there yet.
 */
#[TypeScript]
final class FileListItemData extends ListPageItemData
{
    public function __construct(
        string $key,
        string $label,
        string $line,
        string $href,
        public readonly string|null $shareHref,
        public readonly string $shareLabel,
    ) {
        parent::__construct(key: $key, label: $label, line: $line, href: $href, icon: Icon::File);
    }
}
