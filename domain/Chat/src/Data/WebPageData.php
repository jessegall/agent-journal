<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Dto\WebPage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page on the web an agent found: its title, its address and the site it stands on.
 */
#[TypeScript]
final class WebPageData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $url,
        public readonly string $site,
    ) {}

    /**
     * The page as a chat shows it.
     */
    public static function fromWebPage(WebPage $page): self
    {
        return new self($page->title, $page->url, (string) parse_url($page->url, PHP_URL_HOST));
    }
}
