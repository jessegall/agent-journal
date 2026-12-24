<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Options\Option;
use Domain\Automation\Dto\ServiceAllowance;
use Domain\Automation\Enums\ChangePermission;

/**
 * The integrations an automation uses, by their reference, each with whether its owner approves its changes one by one, or
 * who allowed them all.
 */
final readonly class ServiceUseBag
{
    /**
     * @param  array<string, array<string, mixed>>  $uses
     */
    public function __construct(public array $uses = []) {}

    /**
     * The integrations with the change in them: one given as null is left out, and any other takes its new choice.
     *
     * @param  array<string, array<string, mixed>|null>  $change
     * @return self
     */
    public function with(array $change): self
    {
        $uses = [...$this->uses, ...$change];

        return new self(array_filter($uses, is_array(...)));
    }

    /**
     * Whether the automation uses the integration.
     */
    public function includes(string $reference): bool
    {
        return array_key_exists($reference, $this->uses);
    }

    /**
     * The references of the integrations.
     *
     * @return list<string>
     */
    public function references(): array
    {
        return array_map(strval(...), array_keys($this->uses));
    }

    /**
     * How the changes of the integration are allowed: one by one, until its owner allows them all.
     */
    public function permissionOf(string $reference): ChangePermission
    {
        return Option::fromValue($this->uses[$reference]['changes'] ?? null)
            ->map(ChangePermission::from(?))
            ->getOrElse(ChangePermission::Ask);
    }

    /**
     * Whether the changes of one of the integrations are all allowed.
     */
    public function allowsChanges(): bool
    {
        return $this->allowances() !== [];
    }

    /**
     * What the owners of the integrations allowed.
     *
     * @return list<ServiceAllowance>
     */
    public function allowances(): array
    {
        $allowances = [];

        foreach ($this->uses as $reference => $use) {
            if ($this->permissionOf($reference)->is(ChangePermission::Allow)) {
                $allowances[] = new ServiceAllowance($reference, $use['version'], $use['allowedBy']);
            }
        }

        return $allowances;
    }

    /**
     * Whether it names the same integrations with the same choices.
     */
    public function equals(self $other): bool
    {
        return $this->uses == $other->uses;
    }
}
