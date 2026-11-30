<?php

declare(strict_types=1);

namespace App\Http\Components\Publication;

use App\Connections\Layout\LayoutBodyData;
use App\Http\Components\Body\LayoutBody;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Web\Creation\Buildable;
use Closure;

/**
 * The shared recipe of a publication page: its title, metadata and summary, the parts that stay under the header on
 * every tab, then its tabs, of which only the chosen one is read. With no tabs the body is shown instead, read once; a
 * domain hands in neutral values and readers only.
 */
final readonly class PublicationPage
{
    /** @use Buildable<PublicationPageFields> */
    use Buildable;

    protected const string FIELDS = PublicationPageFields::class;

    /**
     * @param  list<Component>  $metadata
     * @param  Closure(): LayoutBodyData  $body
     * @param  list<PublicationTab>  $tabs
     * @param  list<Component>  $standing  shown on every tab under the header, so a tab change keeps them mounted
     */
    public function __construct(
        public string $title,
        public array $metadata,
        public string $summary,
        public Closure $body,
        public array $tabs,
        public array $standing = [],
    ) {}

    /**
     * The page with parts that stay under its header whichever tab is shown, such as the editor of a held draft.
     */
    public function withStanding(Component ...$parts): self
    {
        return clone ($this, ['standing' => array_values($parts)]);
    }

    /**
     * The page as a layout, showing the tab the window's query chose, or the first when it chose none it has.
     */
    public function layout(string $chosen): LayoutTree
    {
        $header = LayoutBox::build()
            ->key('header')
            ->style(BoxStyle::Header)
            ->children(
                LayoutText::build()->key('title')->text($this->title)->style(TextStyle::Heading)->finish(),
                LayoutBox::build()
                    ->key('metadata')
                    ->style(BoxStyle::Row)
                    ->children(...$this->metadata)
                    ->finish(),
                LayoutText::build()->key('summary')->text($this->summary)->style(TextStyle::Muted)->finish(),
            )
            ->finish();

        return LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('publication')
                    ->style(BoxStyle::Stack)
                    ->children($header, ...[...$this->standing, $this->content($chosen)])
                    ->finish(),
            )
            ->finish();
    }

    private function content(string $chosen): Component
    {
        if ($this->tabs === []) {
            return LayoutBody::from(['key' => 'body', 'body' => ($this->body)()]);
        }

        return PublicationTab::setOf($this->tabs, $chosen);
    }
}
