<?php

declare(strict_types=1);

namespace Domain\Secrets\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Secrets\Models\Secret;

/**
 * A secret as the reader beside its list shows it, built from the model.
 */
final class SecretReaderData extends RecordReaderData
{
    /**
     * The secret with its token and when its value was last changed.
     */
    public static function fromSecret(Secret $secret): RecordReaderData
    {
        return self::titled($secret->name)
            ->withIcon(Icon::Lock)
            ->withCopyableField(__('secrets.reader.token'), $secret->token())
            ->withTimeField(__('secrets.reader.changed'), $secret->replaced_at->toImmutable());
    }
}
