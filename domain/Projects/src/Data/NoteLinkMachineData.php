<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The machine a program connected from: the linked folder it connected in, the user of that link, the digest of the
 * machine's mark and what the machine is called.
 */
final class NoteLinkMachineData extends CommandData
{
    /**
     * @param  string  $folder
     * @param  string  $userId
     * @param  string  $machineMark
     * @param  Option<string>  $machineName
     */
    public function __construct(
        #[Max(1000)]
        public readonly string $folder,
        public readonly string $userId,
        #[Max(64)]
        public readonly string $machineMark,
        #[Max(255)]
        public readonly Option $machineName = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $folder
     * @param  string  $userId
     * @param  string  $machineMark
     * @param  Option<string>  $machineName
     * @return static
     */
    public static function new(
        string $folder,
        string $userId,
        string $machineMark,
        Option $machineName = new None(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
