<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;

/**
 * A subject of the help, such as the automations, with its pages in the order they are read.
 */
final readonly class HelpSubject
{
    /**
     * @param  string  $key  what it is called in an address
     * @param  string  $title
     * @param  Icon|ExtensionIcon  $icon
     * @param  non-empty-list<HelpPage>  $pages
     * @param  Option<string>  $heading  the name above the subjects that stand together with it
     */
    public function __construct(
        public string $key,
        public string $title,
        public Icon|ExtensionIcon $icon,
        public array $pages,
        public Option $heading = new None(),
    ) {}

    /**
     * Where it stands among the subjects: where its first page does.
     */
    public function position(): int
    {
        return $this->pages[0]->position;
    }

    /**
     * The page of the subject with the name; none for a name it does not have.
     *
     * @param  string  $name
     * @return Option<HelpPage>
     */
    public function pageNamed(string $name): Option
    {
        return Option::fromValue(array_find($this->pages, static fn (HelpPage $page): bool => $page->name === $name));
    }
}
