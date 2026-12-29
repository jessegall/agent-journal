<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\ChangePermission;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Illuminate\Container\Attributes\Scoped;

/**
 * Checks a change of the integrations of an automation, and keeps with each allowance who gave it and what it was given
 * for.
 */
#[Scoped]
final readonly class ServiceUseEditor
{
    /**
     * What a change of the integrations takes.
     *
     * @var array<string, list<string>>
     */
    public const array RULES = [
        'integrations' => ['array', 'max:30'],
        'integrations.*' => ['nullable', 'array:changes'],
        'integrations.*.changes' => ['nullable', 'in:ask,allow'],
    ];

    /**
     * An integration whose changes its owner approves one by one.
     */
    private const array NEEDS_OWNER = [
        'changes' => ChangePermission::Ask->value,
        'version' => null,
        'allowedBy' => null,
    ];

    public function __construct(
        private Factory $validation,
        private ServiceRegistry $services,
        private AgentUsers $access,
    ) {}

    /**
     * The fields with their change of the integrations as it is stored, when they have one.
     *
     * @param  Actor  $editor
     * @param  RecordReference  $home
     * @param  ServiceUseBag  $before
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function checkedIn(Actor $editor, RecordReference $home, ServiceUseBag $before, array $fields): array
    {
        foreach (Option::fromArraysValue($fields, 'integrations') as $change) {
            return [
                ...$fields,
                'integrations' => $this->checked($editor, $home, $before, $change),
            ];
        }

        return $fields;
    }

    /**
     * The change as it is stored. Refused for an integration that is not one of the owner of the record, and for
     * changes that are all allowed by anyone but the owner of the integration.
     *
     * @param  Actor  $editor
     * @param  RecordReference  $home
     * @param  ServiceUseBag  $before
     * @param  array<string, array<string, mixed>|null>  $change
     * @return array<string, array<string, mixed>|null>
     *
     * @throws ValidationException
     */
    public function checked(Actor $editor, RecordReference $home, ServiceUseBag $before, array $change): array
    {
        $this->validation->make(['integrations' => $change], self::RULES)->validate();

        $chosen = array_filter($change, is_array(...));
        $standings = $this->services->standingsOf(new ServiceUseBag($chosen), $home);
        $checked = array_filter($change, is_null(...));

        foreach ($chosen as $reference => $choice) {
            $isUsed = $before->includes($reference);

            if (! $isUsed && ! array_key_exists($reference, $standings)) {
                self::refuse($reference, __('automation.refused.service_unavailable'));
            }

            $permission = ChangePermission::from($choice['changes'] ?? $before->permissionOf($reference)->value);

            if (! $isUsed || $permission->isNot($before->permissionOf($reference))) {
                $checked[$reference] = $this->useWith($permission, $editor, $reference, $standings);
            }
        }

        return $checked;
    }

    /**
     * The use of the integration as it is stored with the permission.
     *
     * @param  ChangePermission  $permission
     * @param  Actor  $editor
     * @param  string  $reference
     * @param  array<string, ServiceStanding>  $standings
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function useWith(ChangePermission $permission, Actor $editor, string $reference, array $standings): array
    {
        if ($permission->is(ChangePermission::Allow)) {
            return $this->allowanceBy($editor, $reference, $standings);
        }

        return self::NEEDS_OWNER;
    }

    /**
     * That the editor allows all changes of its own integration.
     *
     * @param  Actor  $editor
     * @param  string  $reference
     * @param  array<string, ServiceStanding>  $standings
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function allowanceBy(Actor $editor, string $reference, array $standings): array
    {
        $standing = Option::fromArraysValue($standings, $reference)
            ->filter(static fn (ServiceStanding $one): bool => $one->ownerActorId === $editor->actorId());

        if ($standing->isEmpty() || $this->access->isAgent($editor)) {
            self::refuse($reference, __('automation.refused.service_owner_only'));
        }

        return [
            'changes' => ChangePermission::Allow->value,
            'version' => $standing->get()->version,
            'allowedBy' => $editor->actorId(),
        ];
    }

    /**
     * Refuses the change at the integration it is about.
     *
     * @throws ValidationException
     */
    private static function refuse(string $reference, string $reason): never
    {
        throw ValidationException::withMessages(["integrations.{$reference}" => $reason]);
    }
}
