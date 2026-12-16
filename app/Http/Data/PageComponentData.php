<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\DomainFolder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A Vue component a page names for a layout to draw, such as the reader beside a list: the domain it belongs to, or none
 * for the app's own, and its path under that owner's resources/js.
 */
#[TypeScript]
final class PageComponentData extends JournalData
{
    /**
     * The domain namespace.
     */
    private const string DOMAIN_NAMESPACE = 'Domain';

    public function __construct(
        public readonly string|null $owner,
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
        return new self(self::ownerFolderOf($page), $path);
    }

    /**
     * The folder under domain/ of the domain a page belongs to; none for a core page.
     *
     * @param  class-string  $page
     * @return string|null
     */
    private static function ownerFolderOf(string $page): string|null
    {
        if (! str_starts_with($page, self::DOMAIN_NAMESPACE.'\\')) {
            return null;
        }

        return DomainFolder::of($page);
    }
}
