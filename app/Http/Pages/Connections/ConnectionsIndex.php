<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Page;

use App\Connections\Data\ConnectProjectWindowData;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Heading\HeadedPage;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Settings\SettingsGroup;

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
    public function of(ConnectProjectWindowData $connections, string $returnAddress): DeclaredLayoutData
    {
        $head = [
            LayoutPartData::build()->asText()->key('title')->value('Connected projects')->style('heading')->finish(),
            LayoutPartData::build()
                ->asText()
                ->key('count')
                ->value((string) count($connections->bindings->rows))
                ->style('muted')
                ->finish(),
            ...$this->backTo($returnAddress),
        ];

        $group = SettingsGroup::build()->key('projects')->title('Connected projects')->finish()
            ->leading()
            ->withRows($this->group->rowOf($connections));

        return HeadedPage::of(
            'connections',
            $head,
            LayoutPartData::build()
                ->asBox()
                ->key('settings-page')
                ->style('settings-page')
                ->children($group->part())
                ->finish(),
        );
    }

    /**
     * @return list<LayoutPartData>
     */
    private function backTo(string $returnAddress): array
    {
        if ($returnAddress === '') {
            return [];
        }

        return [LayoutPartData::build()
            ->asAction()
            ->key('back')
            ->label('Back')
            ->action(LayoutActionData::build()->href($returnAddress)->finish())
            ->style('ghost')
            ->finish()];
    }
}
