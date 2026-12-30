<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Contracts\MachineContract;
use Domain\Projects\Contracts\ProjectBundleContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\ProjectBundleFilters;
use Domain\Terminals\Data\MachinePrivateFilesData;
use Domain\Terminals\Data\MachineProjectData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Models\MachineAgent;
use Illuminate\Support\Collection;

/**
 * The project bundles that can start a run on this machine.
 */
final readonly class MachineProjectFiles
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * Records file preparations and returns the runs whose copies were refused.
     *
     * @param  MachineContract  $machine
     * @return list<MachineAgent>
     */
    public function refresh(MachineContract $machine): array
    {
        $refused = [];

        foreach ($this->runsIn($machine, MachineAgentState::Preparing) as $run) {
            foreach ($this->outboundFor($run) as $bundle) {
                $status = $this->preparationOf($run, $bundle);

                if ($status->is(BundleStatus::Ready)) {
                    $run->offerStart();
                } elseif ($status->is(BundleStatus::Refused)) {
                    $run->refuseCopy();

                    $refused[] = $run;
                }
            }
        }

        foreach ($this->runsIn($machine, MachineAgentState::Running) as $run) {
            foreach ($run->return_bundle_id as $id) {
                foreach ($this->bundleFor($run, $id) as $bundle) {
                    if ($bundle->status->is(BundleStatus::Published)) {
                        $run->branchArrived();
                    }
                }
            }
        }

        return $refused;
    }

    /**
     * Whether the branch and its separate private files can travel to the machine.
     */
    private function preparationOf(MachineAgent $run, ProjectBundleContract $bundle): BundleStatus
    {
        if ($bundle->status->isNot(BundleStatus::Ready)) {
            return $bundle->status;
        }

        foreach ($bundle->extrasBundleId as $id) {
            $extras = $this->bundleFor($run, $id)->map(
                static fn (ProjectBundleContract $extra): BundleStatus => $extra->status,
            )
                ->getOrElse(BundleStatus::Refused);

            if ($extras->isNot(BundleStatus::Ready) && $extras->isNot(BundleStatus::Published)) {
                return $extras;
            }
        }

        return $bundle->status;
    }

    /**
     * The exact branch, file and return bundle reserved for the start.
     *
     * @param  MachineContract  $machine
     * @param  string  $session
     * @return Option<MachineProjectData>
     */
    public function forStart(MachineContract $machine, string $session): Option
    {
        $ready = MachineAgent::query()->onMachine($machine->id)->where('state', MachineAgentState::Ready)
            ->where('run_id', $session)->option();

        foreach ($ready as $run) {
            foreach ($this->outboundFor($run) as $bundle) {
                return $this->projectData($run, $bundle);
            }
        }

        return new None();
    }

    /**
     * The oldest runs waiting for a change in the given state.
     *
     * @param  MachineContract  $machine
     * @param  MachineAgentState  $state
     * @return Collection<int, MachineAgent>
     */
    private function runsIn(MachineContract $machine, MachineAgentState $state): Collection
    {
        return MachineAgent::query()->onMachine($machine->id)->where('state', $state)
            ->oldest('id')->limit(20)->get()->toBase();
    }

    /**
     * The outbound bundle of the run if the project still holds it.
     *
     * @param  MachineAgent  $run
     * @return Option<ProjectBundleContract>
     */
    private function outboundFor(MachineAgent $run): Option
    {
        foreach ($run->outbound_bundle_id as $id) {
            return $this->bundleFor($run, $id);
        }

        return new None();
    }

    /**
     * The given bundle when it belongs to the project of this run.
     *
     * @param  MachineAgent  $run
     * @param  string  $id
     * @return Option<ProjectBundleContract>
     */
    private function bundleFor(MachineAgent $run, string $id): Option
    {
        $filters = ProjectBundleFilters::forProject($run->project_id)->only($id);

        return Option::fromValue($this->projects->findBundles($filters)->first());
    }

    /**
     * The project instructions when the complete size, commit and return address are known.
     *
     * @param  MachineAgent  $run
     * @param  ProjectBundleContract  $bundle
     * @return Option<MachineProjectData>
     */
    private function projectData(MachineAgent $run, ProjectBundleContract $bundle): Option
    {
        if ($bundle->manifest->isEmpty() || $bundle->commit->isEmpty() || $run->return_bundle_id->isEmpty()) {
            return new None();
        }

        $manifest = $bundle->manifest->get();
        $extras = $bundle->extrasBundleId->flatMap($this->bundleFor($run, ?))->flatMap($this->privateData(...));

        $data = MachineProjectData::from([
            'projectId' => $bundle->projectId,
            'bundleId' => $bundle->id,
            'returnId' => $run->return_bundle_id->get(),
            'branch' => $bundle->branch,
            'commit' => $bundle->commit->get(),
            'bytes' => $manifest->bytes,
            'digest' => $manifest->digest,
            'extras' => $extras,
            'prepareCommand' => $bundle->prepareCommand,
            'snapshot' => $bundle->source->is(BundleSource::SnapshotDepot),
        ]);

        return new Some($data);
    }

    /**
     * The delivery instructions for a completed private bundle.
     *
     * @param  ProjectBundleContract  $bundle
     * @return Option<MachinePrivateFilesData>
     */
    private function privateData(ProjectBundleContract $bundle): Option
    {
        return $bundle->manifest->map(static fn ($manifest): MachinePrivateFilesData => MachinePrivateFilesData::from([
            'bundleId' => $bundle->id,
            'bytes' => $manifest->bytes,
            'digest' => $manifest->digest,
            'paths' => $bundle->privatePaths,
        ]));
    }
}
