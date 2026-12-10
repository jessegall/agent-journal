<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Contracts;

use App\Deprecated\Assignments\AssigneeDefinition;
use App\Deprecated\Assignments\Exceptions\AssigneeTypeRepeated;
use App\Deprecated\Assignments\Exceptions\AssignmentProviderInvalid;
use App\Deprecated\Assignments\Exceptions\AssignmentTypeRepeated;

/**
 * Where the application's composition registers which provider answers for each record type and actor type. Only the
 * domain foundation and Core's own providers call it, while the application boots.
 *
 * @deprecated
 */
interface AssignmentRegistration
{
    /**
     * @param  class-string<AssignableProvider>  $providerClass
     *
     * @throws AssignmentTypeRepeated
     * @throws AssignmentProviderInvalid
     */
    public function registerRecord(string $type, string $providerClass): void;

    /**
     * @throws AssigneeTypeRepeated
     * @throws AssignmentProviderInvalid
     */
    public function registerAssignees(AssigneeDefinition $definition): void;
}
