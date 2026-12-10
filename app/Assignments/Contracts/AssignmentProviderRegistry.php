<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Assignments\Exceptions\AssignmentProviderInvalid;
use App\Assignments\Exceptions\AssignmentTypeUnavailable;

/**
 * The provider that answers for a record type or an actor type, built for this request. Core-private: the writer and
 * the readers ask it; only the composition sites register them.
 *
 * @deprecated
 */
interface AssignmentProviderRegistry
{
    /**
     * Whether a provider answers for this record type.
     */
    public function hasRecordProvider(string $type): bool;

    /**
     * @throws AssignmentTypeUnavailable
     * @throws AssignmentProviderInvalid
     */
    public function recordProvider(string $type): AssignableProvider;

    /**
     * Refuses a record type no domain registered, before anything is resolved or written.
     *
     * @throws AssignmentTypeUnavailable
     */
    public function assertRegistered(string $type): void;

    /**
     * @throws AssignmentTypeUnavailable
     * @throws AssignmentProviderInvalid
     */
    public function assigneeProvider(string $type): AssigneeProvider;
}
