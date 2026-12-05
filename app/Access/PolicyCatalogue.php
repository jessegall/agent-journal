<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\Policy;
use App\Access\Contracts\PolicyCatalogue as PolicyCatalogueContract;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Exceptions\GrantNotRegistered;
use App\Access\Exceptions\PolicyDefinitionConflict;
use App\Agents\Enums\AccessType;
use App\Domains\Contracts\DomainAvailability;
use App\Support\Registry;
use Illuminate\Container\Container;

/**
 * The policies registered at boot, each kept with its owner: one owner guards a model, which has at most one record
 * policy; an owner's accesses grant only while the owner is available, read for the request asking.
 */
final class PolicyCatalogue implements PolicyCatalogueContract
{
    /**
     * @var Registry<array{string, PolicyDefinition}>
     */
    private readonly Registry $byPolicy;

    /**
     * @var Registry<string>
     */
    private readonly Registry $modelOwners;

    /**
     * @var Registry<string>
     */
    private readonly Registry $recordPolicies;

    /**
     * Each policy by its name without the namespace, which a stored grant keeps, so moving a class keeps its grants.
     *
     * @var Registry<class-string<Policy>>
     */
    private readonly Registry $byName;

    public function __construct()
    {
        $this->byPolicy = Registry::replacing(GrantNotRegistered::forPolicy(...));
        $this->modelOwners = Registry::replacing(GrantNotRegistered::forModel(...));
        $this->recordPolicies = Registry::replacing(GrantNotRegistered::forModel(...));
        $this->byName = Registry::replacing(GrantNotRegistered::forPolicy(...));
    }

    public function register(string $owner, PolicyDefinition $definition): void
    {
        $model = $definition->model();
        $name = class_basename($definition->policy);
        $this->assertCanRegister($owner, $definition, $name);

        $this->modelOwners->put($model, $owner);

        $this->byPolicy->put($definition->policy, [$owner, $definition]);
        $this->byName->put($name, $definition->policy);

        if ($definition->isRecord()) {
            $this->recordPolicies->put($model, $definition->policy);
        }
    }

    public function assertSupported(string $policy, AccessType $access): void
    {
        $this->supportedEntry($policy, $access);
    }

    public function assertGrantable(string $policy, AccessType $access): void
    {
        [$owner] = $this->supportedEntry($policy, $access);

        if (! Container::getInstance()->make(DomainAvailability::class)->isEnabled($owner)) {
            throw GrantNotRegistered::for($policy, $access);
        }
    }

    public function policyNamed(string $name): string
    {
        return $this->byName->get($name);
    }

    public function definitionOf(string $policy): PolicyDefinition
    {
        return $this->byPolicy->get($policy)[1];
    }

    public function definitions(): array
    {
        return $this->policiesOf($this->byPolicy->all());
    }

    public function grantable(): array
    {
        $availability = Container::getInstance()->make(DomainAvailability::class);

        $grantable = array_filter(
            $this->byPolicy->all(),
            fn (array $entry): bool => $availability->isEnabled($entry[0]),
        );

        return $this->policiesOf($grantable);
    }

    /**
     * @return array{string, PolicyDefinition}
     *
     * @throws GrantNotRegistered
     */
    private function supportedEntry(string $policy, AccessType $access): array
    {
        $refusal = GrantNotRegistered::for($policy, $access);
        $entry = $this->byPolicy->find($policy)->getOrThrow($refusal);

        if (! $entry[1]->supports($access)) {
            throw $refusal;
        }

        return $entry;
    }

    private function assertCanRegister(string $owner, PolicyDefinition $definition, string $name): void
    {
        $model = $definition->model();
        $modelOwner = $this->modelOwners->find($model)->getOrElse($owner);

        if ($modelOwner !== $owner) {
            throw PolicyDefinitionConflict::forModel($model, $modelOwner, $owner);
        }

        $registered = $this->byPolicy->find($definition->policy);

        if ($registered->isDefined()) {
            throw PolicyDefinitionConflict::forPolicy($definition->policy, $registered->get()[0], $owner);
        }

        $sameName = $this->byName->find($name);

        if ($sameName->isDefined()) {
            throw PolicyDefinitionConflict::forName($name, $sameName->get(), $definition->policy);
        }

        $recordPolicy = $this->recordPolicies->find($model);

        if ($definition->isRecord() && $recordPolicy->isDefined()) {
            throw PolicyDefinitionConflict::forRecordPolicy($model, $recordPolicy->get(), $definition->policy);
        }
    }

    /**
     * @param  array<array{string, PolicyDefinition}>  $entries
     * @return list<PolicyDefinition>
     */
    private function policiesOf(array $entries): array
    {
        $definitions = array_map(fn (array $entry): PolicyDefinition => $entry[1], $entries);

        return array_values($definitions);
    }
}
