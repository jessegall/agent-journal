<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\ChangePermission;
use Domain\Automation\Enums\ServiceState;
use Domain\Automation\Support\ServiceUses;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An integration as the form and the page of an automation show it.
 */
#[TypeScript]
final class AutomationIntegrationData extends JournalData
{
    /**
     * @param  string  $key  the reference the automation names it by
     * @param  string  $reference  the record that stands for it now, such as the account a proposal became
     * @param  string  $name
     * @param  Icon  $icon
     * @param  ServiceState  $state
     * @param  string  $stateLabel
     * @param  bool  $hasChanges  whether one of its actions does more than read
     * @param  ChangePermission  $changes  whether its changes ask first for this automation
     * @param  bool  $isMine  whether the viewer manages it, and so signs in and allows its changes
     * @param  string  $href  where its owner signs in; empty for one that is gone
     */
    public function __construct(
        public readonly string $key,
        public readonly string $reference,
        public readonly string $name,
        public readonly Icon $icon,
        public readonly ServiceState $state,
        public readonly string $stateLabel,
        public readonly bool $hasChanges,
        public readonly ChangePermission $changes,
        public readonly bool $isMine,
        public readonly string $href,
    ) {}

    /**
     * The integrations an automation uses, as the viewer sees them.
     *
     * @param  ServiceUses  $uses
     * @param  array<string, ServiceStanding>  $standings  by the reference the automation names each by
     * @param  string  $viewerId
     * @return list<self>
     */
    public static function listOf(ServiceUses $uses, array $standings, string $viewerId): array
    {
        $items = [];

        foreach ($uses->references() as $reference) {
            $items[] = array_key_exists($reference, $standings)
                ? self::of($reference, $standings[$reference], $uses->permissionOf($reference), $viewerId)
                : self::gone($reference);
        }

        return $items;
    }

    /**
     * An integration someone can choose, whose changes ask first.
     */
    public static function choice(ServiceStanding $standing, string $viewerId): self
    {
        return self::of($standing->reference, $standing, ChangePermission::Ask, $viewerId);
    }

    /**
     * The integration as it stands.
     */
    private static function of(
        string $key,
        ServiceStanding $standing,
        ChangePermission $changes,
        string $viewerId,
    ): self {
        return new self(
            $key,
            $standing->reference,
            $standing->name,
            $standing->icon,
            $standing->state,
            $standing->state->label(),
            $standing->hasChanges,
            $changes,
            $standing->ownerActorId === $viewerId,
            $standing->href,
        );
    }

    /**
     * One that was removed, or that belongs to somebody else than the owner of the chat.
     */
    private static function gone(string $key): self
    {
        return new self(
            $key,
            $key,
            __('automation.service_gone'),
            Icon::Connections,
            ServiceState::Gone,
            ServiceState::Gone->label(),
            false,
            ChangePermission::Ask,
            false,
            '',
        );
    }
}
