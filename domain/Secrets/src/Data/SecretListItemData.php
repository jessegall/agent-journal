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
     * The secret with when it was saved last, linking to its page.
     */
    public static function fromSecret(Secret $secret): ListPageItemData
    {
        $line = __('secrets.list.changed', ['when' => $secret->updated_at->ago()]);

        return self::atRoute($secret->id, $secret->name, Icon::Lock, 'secrets.show')->withLine($line);
    }
}
