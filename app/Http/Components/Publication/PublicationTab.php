<?php

declare(strict_types=1);

namespace App\Http\Components\Publication;

use App\Http\Components\Component\Component;
use App\Http\Components\Tabs\LayoutTabData;
use App\Http\Components\Tabs\Tabs;
use Closure;

/**
 * One tab of a publication: its key, its label, and the reader of its content, called only when the tab is shown.
 */
final readonly class PublicationTab
{
    /**
     * @param  Closure(): Component  $read
     */
    private function __construct(
        public string $key,
        public string $label,
        public Closure $read,
    ) {}

    /**
     * The tab set of these tabs, with the tab the window's query chose, or the first when it chose none they have, as
     * the only one read.
     *
     * @param  non-empty-list<self>  $tabs
     */
    public static function setOf(array $tabs, string $chosen): Tabs
    {
        $shown = $tabs[0];

        foreach ($tabs as $tab) {
            if ($tab->key === $chosen) {
                $shown = $tab;
            }
        }

        $choices = array_map(
            fn (self $tab) => LayoutTabData::build()
                ->key($tab->key)
                ->label($tab->label)
                ->isChosen($tab->key === $shown->key)
                ->finish(),
            $tabs,
        );

        return Tabs::from(['key' => 'tabs', 'choices' => $choices, 'shown' => ($shown->read)()]);
    }

    /**
     * @param  Closure(): Component  $read
     */
    public static function deferred(string $key, string $label, Closure $read): self
    {
        return new self($key, $label, $read);
    }
}
