<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * The forms of an integration account's reader: Clone a repository into a project, and Disconnect.
 */
final readonly class IntegrationFormFactory
{
    /**
     * The form that clones one of the account's repositories into a new project.
     */
    public static function cloneForm(IntegrationAccountResource $account): CreationFormData
    {
        $url = ReaderActionAddress::of(CreateRepositoryImportCommand::class, $account->id);

        return CreationFormData::of(DialogReferenceData::to(CreateRepositoryImportCommand::class), __('integrations.form.clone'), [CreationFieldData::text('repository', __('integrations.form.clone_form.label'), 'owner/name')], __('integrations.form.clone_form.submit'), $url);
    }
}
