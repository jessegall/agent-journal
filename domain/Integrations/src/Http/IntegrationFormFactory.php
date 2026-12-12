<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Enums\CreationFieldType;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * The forms of an integration account's reader: Clone a repository into a project, and Disconnect.
 */
final readonly class IntegrationFormFactory
{
    /**
     * The word on the Clone button.
     */
    public const string CLONE = 'Clone a repository';

    /**
     * The word on the Disconnect button.
     */
    public const string DISCONNECT = 'Disconnect';

    /**
     * The form that clones one of the account's repositories into a new project.
     */
    public static function cloneForm(IntegrationAccountResource $account): CreationFormData
    {
        $url = ReaderActionAddress::of(CreateRepositoryImportCommand::class, $account->id);

        return CreationFormData::of('integrations.clone', self::CLONE, [CreationFieldData::from([
            'name' => 'repository',
            'label' => 'Repository',
            'type' => CreationFieldType::Text,
            'placeholder' => 'owner/name',
        ])], 'Clone', $url);
    }

    /**
     * The form that disconnects the account and erases the journal's copy of its token.
     */
    public static function disconnectForm(IntegrationAccountResource $account): CreationFormData
    {
        $url = ReaderActionAddress::of(DeleteIntegrationAccountCommand::class, $account->id, [
            'after' => route('integrations.index', absolute: false),
            'notice' => $account->disconnectedNotice(),
        ]);

        $title = "Disconnect {$account->provider->label()}";

        return CreationFormData::of('integrations.disconnect', $title, [], self::DISCONNECT, $url);
    }
}
