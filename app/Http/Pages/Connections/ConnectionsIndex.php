<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\Data\ConnectProjectWindowData;
use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Heading\HeadedPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Settings\SettingsGroup;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;

/**
 * Connected projects on its own page: the head names it with the count of connected folders and leads Back to the
 * page of this journal that opened it, and the body holds the same group Settings shows.
 */
final readonly class ConnectionsIndex extends Page
{
    public function __construct(private ConnectedProjectsGroup $group) {}

    /**
     * @param  string  $returnAddress  the path on this journal that opened the page, or '' for none
     */
    public function of(ConnectProjectWindowData $connections, string $returnAddress): LayoutTree
    {
        $head = [
            LayoutText::build()->key('title')->text('Connected projects')->style(TextStyle::Heading)->finish(),
            LayoutText::build()
                ->key('count')
                ->text((string) count($connections->bindings->rows))
                ->style(TextStyle::Muted)
                ->finish(),
            ...$this->backTo($returnAddress),
        ];

        $group = SettingsGroup::build()->key('projects')->title('Connected projects')->finish()
            ->leading()
            ->withRows($this->group->rowOf($connections));

        return HeadedPage::of(
            'connections',
            $head,
            LayoutBox::build()
                ->key('settings-page')
                ->style(BoxStyle::SettingsPage)
                ->children($group->part())
                ->finish(),
        );
    }

    /**
     * @return list<Component>
     */
    private function backTo(string $returnAddress): array
    {
        if ($returnAddress === '') {
            return [];
        }

        return [LayoutAction::build()
            ->key('back')
            ->label('Back')
            ->action(LayoutActionData::build()->href($returnAddress)->finish())
            ->style(ActionStyle::Ghost)
            ->finish()];
    }
}
