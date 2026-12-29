<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Menus;

use App\Engine\Bus\Command;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Override;

/**
 * Adds one step about the notes to the menu of every record of one class, which runs a command with the id of the record.
 */
abstract readonly class NotesMenuExtension implements MenuExtension
{
    /**
     * @param  class-string<RootModel>  $recordClass
     * @param  class-string<Command>  $command
     * @param  string  $field  the value of the command that takes the id
     * @param  string  $label
     */
    protected function __construct(
        private string $recordClass,
        private string $command,
        private string $field,
        private string $label,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $record = RecordReference::findInText($request->subject)->filter($this->isOfClass(...));

        foreach ($record as $reference) {
            $address = ReaderActionAddress::withoutRecord($this->command, [$this->field => $reference->id]);
            $step = PageActionData::post($this->label, $address);

            return $menu->withGroup(MenuGroupData::ofActions('test-notes', [$step]));
        }

        return $menu;
    }

    /**
     * Whether the menu is about a record of the class.
     */
    private function isOfClass(RecordReference $record): bool
    {
        return $record->isOf($this->recordClass);
    }
}
