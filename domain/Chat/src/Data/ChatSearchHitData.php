<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A result shown under a search, with the title or path and the place it came from.
 */
#[TypeScript]
final class ChatSearchHitData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $href
     * @param  Option<string>  $site
     * @param  Option<int>  $line
     * @param  Option<string>  $excerpt
     * @param  Option<string>  $file
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $href = new None(),
        public readonly Option $site = new None(),
        public readonly Option $line = new None(),
        public readonly Option $excerpt = new None(),
        public readonly Option $file = new None(),
    ) {}

    /**
     * A reported file hit, with a checkout path when the tool gave a relative path inside the folder.
     *
     * @param  string  $path
     * @param  Option<int>  $line
     * @param  Option<string>  $excerpt
     * @param  Option<string>  $folder
     * @return self
     */
    public static function ofFile(
        string $path,
        Option $line = new None(),
        Option $excerpt = new None(),
        Option $folder = new None(),
    ): self {
        foreach ($folder as $workingFolder) {
            $prefix = rtrim($workingFolder, '/').'/';

            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
            }
        }

        $relative = preg_replace('~^(?:\./)+~', '', $path);
        $safe = is_string($relative) && preg_match('~^(?!/|-)(?!.*(?:^|/)\.\.(?:/|$))[^\x00-\x1f]+$~D', $relative);
        $file = Option::when($safe, $relative);

        return new self($path, line: $line, excerpt: $excerpt, file: $file);
    }
}
