<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Bus\Contracts\CommandCreationAccess;
use Attribute;

/**
 * The one declaration of an application command: the policy that guards it and the access it asks for.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Authorize
{
    /**
     * @param  class-string<Policy>  $policy
     * @param  class-string<CommandCreationAccess>|null  $creationAccess  admits the caller past its profile's grants
     * @param  string|null  $argument  the command's property the policy method decides on after the caller, such as
     *                                 the members an inbox opens with; null when it decides on the model or a record
     * @param  string|null  $record  the command's property holding the id of the record the policy decides on, when it
     *                               is not named for the model (runId for a ProcessRun); null for <model>Id
     * @param  string|null  $through  the model scope that finds the record by that id when the id is not its own, such as
     *                                a task found by the run it has (hasRun)
     * @param  list<string>  $across  the resolver narrowings that lift the caller's view before the read, such as
     *                               acrossActors, when the policy itself decides about records of other actors
     */
    public function __construct(
        public string $policy,
        public AccessType $access,
        public string|null $creationAccess = null,
        public string|null $argument = null,
        public string|null $record = null,
        public string|null $through = null,
        public array $across = [],
    ) {}

    /**
     * The declaration as an audit line's fields: the policy, the model it guards and the access.
     *
     * @return array{policy: class-string<Policy>, model: string, access: string}
     */
    public function auditFields(): array
    {
        return [
            'policy' => $this->policy,
            'model' => $this->policy::model(),
            'access' => $this->access->value,
        ];
    }
}
