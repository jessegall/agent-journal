<?php

declare(strict_types=1);

namespace Domain\Secrets\Data;

use App\Engine\Data\JournalData;
use Domain\Secrets\Models\Secret;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A secret to choose by its name, with the token that stands for it.
 */
#[TypeScript]
final class SecretChoiceData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $token,
    ) {}

    /**
     * The choice of the secret.
     */
    public static function fromSecret(Secret $secret): self
    {
        return self::from([
            'name' => $secret->name,
            'token' => $secret->token(),
        ]);
    }
}
