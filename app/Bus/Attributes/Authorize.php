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
     */
    public function __construct(
        public string $policy,
        public AccessType $access,
        public string|null $creationAccess = null,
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
