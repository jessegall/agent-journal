<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Domain\Automation\Data\Builders\AutomationIntegrationDataBuilder;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\ChangePermission;
use Domain\Automation\Enums\ServiceState;
use Domain\Automation\Support\ServiceUseBag;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An integration as the form and the page of an automation show it.
 */
#[Buildable]
#[TypeScript]
final class AutomationIntegrationData extends JournalData
{
    use AutomationIntegrationDataBuilder;

    /**
     * @param  string  $key  the reference the automation names it by
     * @param  string  $reference  the record that stands for it now, such as the account a proposal became; the key until there is one
     * @param  string  $name
     * @param  Icon  $icon
     * @param  ServiceState  $state
     * @param  string  $stateLabel
     * @param  bool  $hasChanges  whether one of its actions does more than read
     * @param  ChangePermission  $changes  whether its changes need its owner first for this automation
     * @param  bool  $canManage  whether the viewer manages it, and so signs in and allows its changes
     * @param  string  $href  where its owner signs in; empty for one that is gone
     * @param  Option<PageActionData>  $action  what the viewer can do about its state; none for who does not manage it
     * @param  Option<string>  $image  the address of the icon of the service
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
        public readonly bool $canManage,
        public readonly string $href,
        public readonly Option $action,
        public readonly Option $image = new None(),
    ) {}

    /**
     * The integrations an automation uses, as the viewer sees them.
     *
     * @param  ServiceUseBag  $uses
     * @param  array<string, ServiceStanding>  $standings  by the reference the automation names each by
     * @param  string  $viewerId
     * @return list<self>
     */
    public static function listOf(ServiceUseBag $uses, array $standings, string $viewerId): array
    {
        $items = [];

        foreach ($uses->references() as $reference) {
            if (! array_key_exists($reference, $standings)) {
                $items[] = self::gone($reference);

                continue;
            }

            $items[] = self::of($reference, $standings[$reference], $uses->permissionOf($reference), $viewerId);
        }

        return $items;
    }

    /**
     * An integration someone can choose, whose changes need its owner first.
     */
    public static function choice(ServiceStanding $standing, string $viewerId): self
    {
        return self::of($standing->reference->get(), $standing, ChangePermission::Ask, $viewerId);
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
        $canManage = $standing->ownerActorId === $viewerId;

        return self::builder()
            ->key($key)
            ->reference($standing->reference->getOrElse($key))
            ->name($standing->name)
            ->icon($standing->icon)
            ->state($standing->state)
            ->stateLabel($standing->state->label())
            ->hasChanges($standing->hasChanges)
            ->changes($changes)
            ->canManage($canManage)
            ->href($standing->href)
            ->action($standing->action->filter(static fn (): bool => $canManage))
            ->image($standing->image)
            ->build();
    }

    /**
     * One that was removed, or that belongs to somebody else than the owner of the chat.
     */
    private static function gone(string $key): self
    {
        return self::from([
            'key' => $key,
            'reference' => $key,
            'name' => __('automation.service_gone'),
            'icon' => Icon::Connections,
            'state' => ServiceState::Gone,
            'stateLabel' => ServiceState::Gone->label(),
            'changes' => ChangePermission::Ask,
            'href' => '',
        ]);
    }
}
