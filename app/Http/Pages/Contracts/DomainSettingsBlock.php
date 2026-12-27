<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;

/**
 * What a domain shows above its own settings on the settings page, for what no plain setting can hold. It belongs to
 * the section of the domain the class stands in.
 */
interface DomainSettingsBlock
{
    /**
     * The component that draws it, which gets the content as its settingsBlock.
     */
    public function component(): PageComponentData;

    /**
     * What it shows now; none when the user may not see it.
     *
     * @return Option<JournalData>
     */
    public function content(): Option;

    /**
     * The event groups after which it is read again.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array;
}
