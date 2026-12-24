<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether the owner of an integration approves its changes one by one while an automation works, or allows them all.
 */
#[TypeScript]
enum ChangePermission: string
{
    use ComparesSelf;

    case Ask = 'ask';
    case Allow = 'allow';

    /**
     * The permission as a user reads it.
     */
    public function label(): string
    {
        return __("automation.change_permission.{$this->value}");
    }
}
