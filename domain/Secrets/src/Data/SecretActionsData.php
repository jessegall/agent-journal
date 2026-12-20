<?php

declare(strict_types=1);

namespace Domain\Secrets\Data;

use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\RecordActionsData;
use Domain\Secrets\Commands\DeleteSecret\DeleteSecretCommand;
use Domain\Secrets\Commands\ReplaceSecret\ReplaceSecretCommand;
use Domain\Secrets\Models\Secret;

/**
 * What the owner can do with a secret, the same in its menu and on its page.
 */
final class SecretActionsData extends RecordActionsData
{
    /**
     * Replacing its value, then deleting it.
     */
    public static function fromSecret(Secret $secret): RecordActionsData
    {
        $replace = CreationFormData::of(
            DialogReferenceData::to(ReplaceSecretCommand::class),
            __('secrets.actions.replace_title', ['name' => $secret->name]),
            [CreationFieldData::password('value', __('secrets.form.new_value'))],
            __('secrets.actions.replace'),
            route('secrets.replace', $secret->id),
        );

        return self::of([])
            ->withForm(__('secrets.actions.replace'), $replace)
            ->withDelete(
                DeleteSecretCommand::class,
                $secret->id,
                __('secrets.actions.delete_question', ['name' => $secret->name]),
                __('secrets.actions.deleted'),
            );
    }
}
