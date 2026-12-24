<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether the changes of an integration ask its owner first while an automation works, or are all allowed.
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
