<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\Data\ConnectProjectWindowData;
use App\Http\Components\Settings\SettingsRow;
use App\Http\Pages\Connections\Partials\ConnectedProjectsPart;
use App\Http\Pages\Page;

/**
 * The Connected projects row, the same on its own page and in Settings: the connect line, the waiting attempts and the
 * connected folders with Revoke, drawn by the shared part.
 */
final readonly class ConnectedProjectsGroup extends Page
{
    public function rowOf(ConnectProjectWindowData $connections): SettingsRow
    {
        $panel = ConnectedProjectsPart::from(['key' => 'projects', 'props' => $connections]);

        return SettingsRow::build()
            ->key('projects')
            ->label('Connected projects')
            ->control($panel)
            ->isBlock(true)
            ->finish();
    }
}
