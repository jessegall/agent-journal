<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\CommandData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\WholeChecks;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * A project's settings of its plugin: the values of the settings its release declares, the file patterns its checks
 * are narrowed to, when they run, how often they read the whole project, and the revision of the project's grant they were read on.
 */
final class UpdateProjectPluginSettingsData extends CommandData
{
    /**
     * @param  array<string, mixed>  $settings  by the key the release declares
     * @param  list<string>  $eligiblePaths  empty for every file the release's checks read
     * @param  CheckRuns  $checkRuns
     * @param  int  $seenRevision
     * @param  WholeChecks  $wholeChecks
     */
    public function __construct(
        #[Present]
        #[Max(50)]
        public readonly array $settings,
        #[Present]
        #[Max(50)]
        public readonly array $eligiblePaths,
        public readonly CheckRuns $checkRuns,
        #[Min(0)]
        public readonly int $seenRevision,
        public readonly WholeChecks $wholeChecks = WholeChecks::Weekly,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  array<string, mixed>  $settings
     * @param  list<string>  $eligiblePaths
     * @param  CheckRuns  $checkRuns
     * @param  int  $seenRevision
     * @param  WholeChecks  $wholeChecks
     * @return static
     */
    public static function new(
        array $settings,
        array $eligiblePaths,
        CheckRuns $checkRuns,
        int $seenRevision,
        WholeChecks $wholeChecks = WholeChecks::Weekly,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
