<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalDto;

/**
 * The commands by which a user handles the shipped parts of one kind of record.
 */
final class ShippedCommands extends JournalDto
{
    /**
     * @param  class-string<Command>  $reset
     * @param  class-string<Command>  $keep
     * @param  class-string<Command>  $takeBack
     */
    public function __construct(
        public readonly string $reset,
        public readonly string $keep,
        public readonly string $takeBack,
    ) {}

    /**
     * The reset of the parts to what the journal ships, which asks first.
     *
     * @param  string  $recordId
     * @param  list<string>  $parts
     * @param  string  $label
     * @return PageActionData
     */
    public function resetOf(string $recordId, array $parts, string $label): PageActionData
    {
        $reset = PageActionData::ofCommand($label, $this->reset, $recordId, ['parts' => $parts]);

        return $reset->withConfirm(__('core.shipped.reset_question'));
    }

    /**
     * Taking the new version of the parts, which asks first.
     *
     * @param  string  $recordId
     * @param  list<string>  $parts
     * @return PageActionData
     */
    public function takeOf(string $recordId, array $parts): PageActionData
    {
        return $this->resetOf($recordId, $parts, __('core.shipped.take'));
    }

    /**
     * Keeping the user's own text of the parts over the new version.
     *
     * @param  string  $recordId
     * @param  list<string>  $parts
     * @return PageActionData
     */
    public function keepOf(string $recordId, array $parts): PageActionData
    {
        return PageActionData::ofCommand(__('core.shipped.keep'), $this->keep, $recordId, ['parts' => $parts]);
    }
}
