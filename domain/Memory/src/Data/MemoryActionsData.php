<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\RecordActionsData;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Models\Memory;

/**
 * A memory's actions in its list item's menu and on its reader, built from the model.
 */
final class MemoryActionsData extends RecordActionsData
{
    /**
     * Editing the memory's text, changing its weight, then deleting it once it is confirmed.
     */
    public static function fromMemory(Memory $memory): self
    {
        $address = ReaderActionAddress::of(UpdateMemoryCommand::class, $memory->id, ['notice' => __('memory.actions.saved')]);

        return self::of([])
            ->withPrimaryForm(__('memory.actions.edit'), self::editFormOf($memory, $address))
            ->withForm(__('memory.actions.weight'), self::weightFormOf($memory, $address))
            ->withDelete(DeleteMemoryCommand::class, $memory->id, __('memory.actions.delete_question'), __('memory.actions.deleted'));
    }

    /**
     * The form that changes the memory's text.
     */
    private static function editFormOf(Memory $memory, string $address): CreationFormData
    {
        $text = CreationFieldData::multiline('text', __('memory.actions.text_label'), __('memory.creation_forms.placeholder'), $memory->text);

        return CreationFormData::of('memory.edit', __('memory.actions.edit'), [$text], __('memory.actions.save'), $address);
    }

    /**
     * The form that changes the memory's weight, from none to nine.
     */
    private static function weightFormOf(Memory $memory, string $address): CreationFormData
    {
        $options = array_map(self::weightOptionOf(...), range(0, 9));
        $weight = CreationFieldData::choice('weight', __('memory.actions.weight_label'), $options, (string) $memory->weight);

        return CreationFormData::of('memory.weight', __('memory.actions.weight'), [$weight], __('memory.actions.save'), $address);
    }

    /**
     * One weight as an option of the form.
     */
    private static function weightOptionOf(int $weight): CreationOptionData
    {
        return CreationOptionData::from(['value' => (string) $weight, 'label' => (string) $weight]);
    }
}
