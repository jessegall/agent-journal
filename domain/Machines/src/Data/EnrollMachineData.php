<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The one request of an unknown machine: its key, its name, what its owner allows and where it came from.
 */
final class EnrollMachineData extends CommandData
{
    public function __construct(
        #[Regex('/\A[a-f0-9]{64}\z/')]
        public readonly string $key,
        #[Max(60), Regex('/\A[^\p{C}]+\z/u')]
        public readonly string $name,
        #[IntegerType, Min(1), Max(65535)]
        public readonly int $places,
        #[IntegerType, Min(1)]
        public readonly int $memoryBytes,
        #[IntegerType, Min(1)]
        public readonly int $diskBytes,
        #[In('front', 'network')]
        public readonly string $door,
        #[Max(45)]
        public readonly string $caller,
        #[IntegerType, Min(1), Max(2147483647)]
        public readonly int $protocol = 1,
    ) {}

    /**
     * Whether the request names the key with this digest.
     */
    public function isOfKey(string $digest): bool
    {
        return hash_equals($digest, $this->key);
    }

    /**
     * Validates what the machine and the door it came through sent.
     *
     * @param  array<string, mixed>  $values
     * @return self
     */
    public static function of(array $values): self
    {
        return self::validateAndCreate($values);
    }
}
