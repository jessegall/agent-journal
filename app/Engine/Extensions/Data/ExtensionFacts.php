<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What an extension says about itself, as read from its files without running them.
 */
final class ExtensionFacts extends JournalData
{
    /**
     * @param  Option<string>  $package
     * @param  Option<string>  $title
     * @param  Option<string>  $description
     * @param  Option<string>  $license
     * @param  list<string>  $authors  only what "Says it is made by" names
     * @param  Option<string>  $madeFor  the commit of the journal it says it was made for
     * @param  list<string>  $requiredDomains  those it needs of the journal and of others, not its own
     * @param  list<string>  $optionalDomains
     * @param  list<string>  $disables
     * @param  list<string>  $pages
     * @param  list<string>  $tools
     * @param  list<string>  $recordTypes
     * @param  list<string>  $states
     * @param  list<string>  $commands
     * @param  list<ExtensionMenuRowData>  $navigation
     * @param  bool  $changesMenu  whether it changes the menu in a way that cannot be drawn
     * @param  list<string>  $settings
     * @param  list<string>  $migrations
     * @param  list<string>  $tables
     * @param  list<string>  $agentTexts
     * @param  list<string>  $everyPage
     * @param  list<string>  $unread  the parts that hold a value that is no literal
     * @param  array<string, string>  $pageTitles  the title of each page that has one of its own, by its class
     * @param  list<string>  $domains  the class of each of its domains, in their order
     * @param  list<ExtensionDomainData>  $domainTexts  what each of its domains calls itself, in their order
     * @param  list<ExtensionScreenshotData>  $screenshots  those that may be shown, in the order of their names
     */
    public function __construct(
        public readonly Option $package = new None(),
        public readonly Option $title = new None(),
        public readonly Option $description = new None(),
        public readonly Option $license = new None(),
        public readonly array $authors = [],
        public readonly Option $madeFor = new None(),
        public readonly array $requiredDomains = [],
        public readonly array $optionalDomains = [],
        public readonly array $disables = [],
        public readonly array $pages = [],
        public readonly array $tools = [],
        public readonly array $recordTypes = [],
        public readonly array $states = [],
        public readonly array $commands = [],
        #[DataCollectionOf(ExtensionMenuRowData::class)]
        public readonly array $navigation = [],
        public readonly bool $changesMenu = false,
        public readonly array $settings = [],
        public readonly array $migrations = [],
        public readonly array $tables = [],
        public readonly array $agentTexts = [],
        public readonly array $everyPage = [],
        public readonly array $unread = [],
        public readonly array $pageTitles = [],
        public readonly array $domains = [],
        #[DataCollectionOf(ExtensionDomainData::class)]
        public readonly array $domainTexts = [],
        #[DataCollectionOf(ExtensionScreenshotData::class)]
        public readonly array $screenshots = [],
    ) {}

    /**
     * The same facts with the tables the installed version made.
     *
     * @param  list<string>  $tables
     * @return self
     */
    public function withTables(array $tables): self
    {
        return clone ($this, ['tables' => $tables]);
    }

    /**
     * The same facts without the migrations, settings, states, record types and domains the others name too.
     */
    public function without(self $others): self
    {
        return clone ($this, [
            'migrations' => array_values(array_diff($this->migrations, $others->migrations)),
            'settings' => array_values(array_diff($this->settings, $others->settings)),
            'states' => array_values(array_diff($this->states, $others->states)),
            'recordTypes' => array_values(array_diff($this->recordTypes, $others->recordTypes)),
            'domains' => array_values(array_diff($this->domains, $others->domains)),
        ]);
    }
}
