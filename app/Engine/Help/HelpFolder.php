<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;

/**
 * A folder with Markdown files that are the help pages about one subject, with what the subject is called in an address
 * and to a reader.
 */
final readonly class HelpFolder
{
    /**
     * @param  string  $path
     * @param  string  $key  what the subject is called in an address, such as automation
     * @param  string  $title
     * @param  Option<Icon|ExtensionIcon>  $icon
     * @param  Option<string>  $heading  the name above the subjects that stand together, such as that of an extension
     */
    public function __construct(
        public string $path,
        public string $key,
        public string $title,
        public Option $icon = new None(),
        public Option $heading = new None(),
    ) {}
}
