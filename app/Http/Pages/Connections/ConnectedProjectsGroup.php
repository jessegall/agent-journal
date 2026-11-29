<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\Data\ConnectProjectWindowData;
use App\Support\Layout\LayoutNativeData;
use App\Support\Layout\LayoutPartData;
use App\Support\Layout\SettingsRow;

/**
 * The Connected projects row, the same on its own page and in Settings: the connect line, the waiting attempts and the
 * connected folders with Revoke, drawn by the shared part.
 */
final readonly class ConnectedProjectsGroup extends ConnectionsPage
{
    public function rowOf(ConnectProjectWindowData $connections): SettingsRow
    {
        $panel = LayoutPartData::build()
            ->asNative()
            ->key('projects')
            ->native(
                LayoutNativeData::build()
                    ->component('connections/ConnectedProjectsPart')
                    ->props($connections)
                    ->finish(),
            )
            ->finish();

        return SettingsRow::build()
            ->key('projects')
            ->label('Connected projects')
            ->control($panel)
            ->isBlock(true)
            ->finish();
    }
}
