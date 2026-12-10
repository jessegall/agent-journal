<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuReplyData;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Deprecated\Http\Palette\Data\PaletteSearchData;
use App\Deprecated\Http\Palette\Data\PaletteSourcesData;
use App\Deprecated\Http\Palette\Data\SearchInput;
use App\Deprecated\Http\Palette\Data\SearchSourcesInput;
use App\Deprecated\Notifications\Data\NotificationChangePage;
use App\Deprecated\Notifications\Data\NotificationPage;
use App\Deprecated\Records\Contracts\TypeProvider;

/**
 * The generated types used by the shell around every page.
 *
 * @deprecated
 */
final class ShellTypeList implements TypeProvider
{
    /**
     * The input and answer Data generated in the shell module.
     */
    public function types(): array
    {
        return [
            NotificationChangePage::class,
            NotificationPage::class,
            PaletteSearchData::class,
            PaletteSourcesData::class,
            RecordMenuReplyData::class,
            RecordMenuTargetData::class,
            SearchInput::class,
            SearchSourcesInput::class,
        ];
    }

    /**
     * The shell's types under their own key, shell.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Shell', 'shell');
    }
}
