<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Url;

/**
 * A release archive a user wants programs from: its link and the SHA-256 its maker gives, the platform it is for, and
 * the programs in it.
 */
final class VerifyToolkitArchiveData extends CommandData
{
    /**
     * The platforms.
     */
    public const array PLATFORMS = ['linux/arm64', 'linux/amd64'];

    /**
     * @param  string  $name
     * @param  string  $url
     * @param  string  $sha256
     * @param  string  $platform
     * @param  list<ArchiveFileData>  $programs
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        #[Trimmed]
        #[Url, Max(2048)]
        public readonly string $url,
        #[Trimmed]
        #[Regex('/^[0-9a-f]{64}$/')]
        public readonly string $sha256,
        #[In(self::PLATFORMS)]
        public readonly string $platform,
        #[Min(1), Max(32)]
        #[DataCollectionOf(ArchiveFileData::class)]
        public readonly array $programs,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  string  $url
     * @param  string  $sha256
     * @param  string  $platform
     * @param  list<ArchiveFileData>  $programs
     * @return static
     */
    public static function new(string $name, string $url, string $sha256, string $platform, array $programs): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Refuses two of its files that would run under one command.
     *
     * @throws ToolkitRefused
     */
    public function assertCommandsDiffer(): void
    {
        $seen = [];

        foreach ($this->programs as $program) {
            $first = $seen[$program->command] ?? null;

            if ($first !== null) {
                throw ToolkitRefused::programTwice($program->command, $first, $program->member);
            }

            $seen[$program->command] = $program->member;
        }
    }

    /**
     * What a user reads when a value is not what it must be.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'url' => __('toolkits.archive_refused.not_public'),
            'sha256' => __('toolkits.archive_refused.sha256'),
            'programs.*.member' => __('toolkits.archive_refused.member'),
            'programs.*.command' => __('toolkits.archive_refused.command'),
        ];
    }

    /**
     * The command each program offers.
     *
     * @return list<string>
     */
    public function commands(): array
    {
        return array_map(static fn (ArchiveFileData $program): string => $program->command, $this->programs);
    }
}
