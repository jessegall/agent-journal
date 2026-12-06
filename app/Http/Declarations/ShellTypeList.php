<?php

declare(strict_types=1);

namespace App\Http\Declarations;

use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Layout\Data\RecordMenuReplyData;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Http\Palette\Data\PaletteSearchData;
use App\Http\Palette\Data\PaletteSourcesData;
use App\Http\Palette\Data\SearchInput;
use App\Http\Palette\Data\SearchSourcesInput;
use App\Notifications\Data\NotificationChangePage;
use App\Notifications\Data\NotificationChangesInput;
use App\Notifications\Data\NotificationPage;
use App\Notifications\Data\NotificationPageInput;
use App\Records\Contracts\TypeProvider;

/**
 * The generated types used by the shell around every page.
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
            NotificationChangesInput::class,
            NotificationPage::class,
            NotificationPageInput::class,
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
