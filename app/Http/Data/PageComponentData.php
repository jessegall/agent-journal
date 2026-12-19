<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\DomainFolder;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A Vue component a page names for a layout to draw, such as the reader beside a list: the domain it belongs to, or none
 * for the app's own, and its path under that owner's resources/js.
 */
#[TypeScript]
final class PageComponentData extends JournalData
{
    /**
     * @param  Option<string>  $owner
     * @param  string  $path
     */
    public function __construct(
        public readonly Option $owner,
        public readonly string $path,
    ) {}

    /**
     * A component of a page's own owner, by its path from the owner's resources/js folder: the domain the page belongs
     * to, or core.
     *
     * @param  class-string  $page
     * @param  string  $path
     * @return self
     */
    public static function ofPage(string $page, string $path): self
    {
        return new self(DomainFolder::find($page), $path);
    }
}
