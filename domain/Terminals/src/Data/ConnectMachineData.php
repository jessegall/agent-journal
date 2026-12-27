<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The name and key digest of the machine that accepted its line.
 */
final class ConnectMachineData extends CommandData
{
    public function __construct(
        #[Max(60), Regex('/\A[^\p{C}]+\z/u')]
        public readonly string $name,
        #[Regex('/\A[a-f0-9]{64}\z/')]
        public readonly string $keyDigest,
    ) {}

    /**
     * Validates the name and digest the machine chose.
     */
    public static function new(string $name, string $keyDigest): self
    {
        return self::validateAndCreate([
            'name' => $name,
            'keyDigest' => $keyDigest,
        ]);
    }
}
