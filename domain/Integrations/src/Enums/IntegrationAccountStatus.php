<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Http\Data\RecordReaderData;
use App\Http\Enums\StateTone;
use Domain\Integrations\Http\IntegrationFormFactory;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an account stands: waiting for its token, or connected with it.
 */
#[TypeScript]
enum IntegrationAccountStatus: string
{
    case Waiting = 'waiting';
    case Connected = 'connected';

    /**
     * The word an account's reader names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting for its token',
            self::Connected => 'Connected',
        };
    }

    /**
     * The tone an account's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting => StateTone::Waiting,
            self::Connected => StateTone::Good,
        };
    }

    /**
     * The reader with the actions an account in this status offers: Clone a repository once connected, and Disconnect.
     */
    public function withActionsOn(RecordReaderData $reader, IntegrationAccountResource $account): RecordReaderData
    {
        $disconnect = IntegrationFormFactory::disconnectForm($account);
        $withDisconnect = $reader->withSecondaryFormAction(IntegrationFormFactory::DISCONNECT, $disconnect);

        return match ($this) {
            self::Waiting => $withDisconnect,
            self::Connected => $withDisconnect->withPrimaryFormAction(IntegrationFormFactory::CLONE, IntegrationFormFactory::cloneForm($account)),
        };
    }
}
