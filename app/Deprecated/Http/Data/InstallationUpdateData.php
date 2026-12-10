<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Data;

use App\Deprecated\Http\Enums\InstallationUpdateStep;
use App\Deprecated\Http\Exceptions\InstallationUpdateInvalid;
use JsonException;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use TypeError;
use ValueError;

/**
 * The updater's last update, as it wrote it for the update bar: the commit and its subject, the step it reached, when
 * it started and last changed, and the commit installed before it.
 *
 * @deprecated
 */
#[TypeScript]
final class InstallationUpdateData extends Data
{
    public function __construct(
        public readonly string $commit,
        public readonly string $subject,
        public readonly InstallationUpdateStep $step,
        public readonly string $startedAt,
        public readonly string $changedAt,
        public readonly string $installedCommit,
    ) {}

    public static function updateOf(string $text): self
    {
        try {
            return self::from(json_decode($text, true, flags: JSON_THROW_ON_ERROR));
        } catch (JsonException|CannotCreateData|TypeError|ValueError $cause) {
            throw InstallationUpdateInvalid::because($cause);
        }
    }
}
