<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Assignments\Contracts\Assignable;
use App\Assignments\Contracts\AssignableProvider;
use App\Assignments\Contracts\AssigneeProvider;
use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Assignments\Exceptions\AssigneeTypeRepeated;
use App\Assignments\Exceptions\AssignmentProviderInvalid;
use App\Assignments\Exceptions\AssignmentTypeRepeated;
use App\Assignments\Exceptions\AssignmentTypeUnavailable;
use App\Records\LinkTypeRegistry;
use App\Support\Data\RecordIdentity;
use App\Support\Reflection\Reflector;
use App\Support\Registry;
use Illuminate\Container\Container;

/**
 * Which provider answers for each assignable record type and each type of actor that can hold records. It keeps class
 * names only and builds a provider when one is asked for, so a provider that holds the request's actor is never kept
 * beyond its request.
 */
final class AssignmentRegistry implements AssignmentProviderRegistry, AssignmentRegistration
{
    /**
     * @var Registry<class-string<AssignableProvider>>
     */
    private readonly Registry $recordProviders;

    /**
     * @var Registry<class-string<AssigneeProvider>>
     */
    private readonly Registry $assigneeProviders;

    public function __construct()
    {
        $this->recordProviders = Registry::once(
            AssignmentTypeUnavailable::forType(...),
            AssignmentTypeRepeated::for(...),
        );

        $this->assigneeProviders = Registry::once(
            AssignmentTypeUnavailable::forType(...),
            AssigneeTypeRepeated::for(...),
        );
    }

    /**
     * @throws AssignmentTypeRepeated
     * @throws AssignmentProviderInvalid
     */
    public function registerRecord(string $type, string $providerClass): void
    {
        RecordIdentity::assertKnownType($type);

        $refusal = AssignmentProviderInvalid::forRecords($type, $providerClass);
        $this->assertSubclass($providerClass, AssignableProvider::class, $refusal);

        $this->recordProviders->put($type, $providerClass);
    }

    /**
     * @throws AssigneeTypeRepeated
     * @throws AssignmentProviderInvalid
     */
    public function registerAssignees(AssigneeDefinition $definition): void
    {
        $refusal = AssignmentProviderInvalid::forAssignees($definition->type, $definition->providerClass);
        $this->assertSubclass($definition->providerClass, AssigneeProvider::class, $refusal);

        $this->assigneeProviders->put($definition->type, $definition->providerClass);
    }

    public function assertRegistered(string $type): void
    {
        $this->recordProviders->get($type);
    }

    public function hasRecordProvider(string $type): bool
    {
        return $this->recordProviders->has($type);
    }

    /**
     * @throws AssignmentTypeUnavailable
     * @throws AssignmentProviderInvalid
     */
    public function recordProvider(string $type): AssignableProvider
    {
        return $this->build($this->recordProviders->get($type), AssignableProvider::class);
    }

    /**
     * @throws AssignmentTypeUnavailable
     * @throws AssignmentProviderInvalid
     */
    public function assigneeProvider(string $type): AssigneeProvider
    {
        return $this->build($this->assigneeProviders->get($type), AssigneeProvider::class);
    }

    /**
     * Every registered record type is a link alias whose model is Assignable. Run once every owner has registered its
     * aliases, after the application booted.
     *
     * @throws AssignmentProviderInvalid
     */
    public function checkRecordModels(LinkTypeRegistry $links): void
    {
        foreach ($this->recordProviders->keys() as $type) {
            $model = $links->modelFor($type);

            $refusal = AssignmentProviderInvalid::forModel($type, $model);
            $this->assertSubclass($model, Assignable::class, $refusal);
        }
    }

    /**
     * Refuses a registered class that does not extend or implement the class it is registered as.
     *
     * @param  class-string  $parent
     *
     * @throws AssignmentProviderInvalid
     */
    private function assertSubclass(string $registeredClass, string $parent, AssignmentProviderInvalid $refusal): void
    {
        if (! Reflector::factory()->isSubclassOf($registeredClass, $parent)) {
            throw $refusal;
        }
    }

    /**
     * Builds the registered class through the container, so a rebound class is the one built, and refuses what does
     * not implement the contract.
     *
     * @template T of object
     *
     * @param  class-string  $registeredClass
     * @param  class-string<T>  $contract
     * @return T
     *
     * @throws AssignmentProviderInvalid
     */
    private function build(string $registeredClass, string $contract): object
    {
        $built = Container::getInstance()->make($registeredClass);

        if (! Reflector::of($contract)->isInstance($built)) {
            throw AssignmentProviderInvalid::forResolved($registeredClass, $built::class, $contract);
        }

        return $built;
    }
}
