<?php

declare(strict_types=1);

namespace Domain\Secrets\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Secrets\Models\Secret;

/**
 * A secret as an item of its list, built from the model.
 */
final class SecretListItemData extends ListPageItemData
{
    /**
     * The secret with its token, linking to its page.
     */
    public static function fromSecret(Secret $secret): ListPageItemData
    {
        return self::atRoute($secret->id, $secret->name, Icon::Lock, 'secrets.show')->withLine($secret->token());
    }
}
