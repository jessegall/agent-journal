<?php

declare(strict_types=1);

namespace App\Web\Data;

use App\Accounts\Data\EligibleAccountsData;
use App\Agents\Drivers\Data\DriverLookData;
use App\Navigation\Data\NavigationCountsData;
use App\Navigation\Data\NavigationData;
use App\Problems\Data\ProblemConsoleData;
use App\Problems\Data\ProblemHelpData;
use App\Problems\Data\ProblemSummaryData;
use App\Problems\Data\ProblemTransitionsData;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectLocationPageData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every page receives beside its own page object: the installation, the viewer, how each driver family is
 * shown, the stable code of the refusal the last form was answered with, the navigation the viewer may see with
 * its counts, and for the owner the projects to choose and the one chosen.
 */
#[TypeScript]
final class AppContextData extends Data
{
    public function __construct(
        public readonly Lazy|InstallationData $installation,
        public readonly Lazy|ViewerData $viewer,
        /**
         * @var Lazy|list<DriverLookData>
         */
        public readonly Lazy|array $drivers,
        public readonly string|Optional $refusalCode,
        public readonly Lazy|NavigationData|Optional $navigation,
        public readonly Lazy|NavigationCountsData|Optional $navigationCounts,
        /**
         * @var list<ProjectData>|Optional
         */
        #[DataCollectionOf(ProjectData::class)]
        public readonly array|Optional $projects = new Optional(),
        // The chosen project's id; null while All projects are shown.
        public readonly string|Optional|null $selectedProject = new Optional(),
        /**
         * For the owner, each driver family's accounts a new main agent may start on and its default model.
         *
         * @var Lazy|list<EligibleAccountsData>|Optional
         */
        public readonly Lazy|array|Optional $startAccounts = new Optional(),
        /**
         * For the owner, the Problems pill's counts, read again on every page change.
         */
        public readonly Lazy|ProblemSummaryData|Optional $problemSummary = new Optional(),
        public readonly Lazy|ProblemConsoleData|Optional $problemConsole = new Optional(),
        public readonly Lazy|ProblemHelpData|Optional $problemHelp = new Optional(),
        public readonly Lazy|ProblemConsoleData|Optional $problemHistory = new Optional(),
        public readonly Lazy|ProblemTransitionsData|Optional $problemTransitions = new Optional(),
        /**
         * For the owner, one page of the places a new agent may start in, only when a partial reload asks for it.
         */
        public readonly Lazy|ProjectLocationPageData|Optional $startLocations = new Optional(),
    ) {}
}
