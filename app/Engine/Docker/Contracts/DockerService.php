<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use Psr\Http\Message\StreamInterface;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dto\DockerUsage;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\ExecState;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Dto\ImageMachine;
use App\Engine\Docker\Dto\ImageSummary;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Exceptions\ExecStreamFailed;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\ImageFetchFailed;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Docker\ExecOutput;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The journal's way to Docker: it builds the images agents run on, and starts and stops their containers.
 */
interface DockerService extends CleanableDocker
{
    /**
     * Builds the image from its Dockerfile, with the Dockerfile's folder as the build's context. One that Docker holds
     * already, built from the same files, stays.
     */
    public function buildImage(DockerImage $image): void;

    /**
     * Builds the image before the deadline, handing each piece of what the build printed to the receiver; a build that
     * fails inside Docker's answer, stops early or leaves no image fails.
     *
     * @param  DockerImage  $image
     * @param  CarbonImmutable  $deadline
     * @param  Closure(string...): void  $receive  called without a piece each second too; ends the build when it throws
     * @return void
     *
     * @throws ImageBuildFailed
     */
    public function buildWithOutput(DockerImage $image, CarbonImmutable $deadline, Closure $receive): void;

    /**
     * What Docker reports of the image; none when Docker holds no image of that name.
     *
     * @param  string  $reference
     * @return Option<ImageInspection>
     */
    public function inspectImage(string $reference): Option;

    /**
     * Every image Docker holds under a tag of the repository.
     *
     * @param  string  $repository
     * @return list<ImageSummary>
     */
    public function imagesOf(string $repository): array;

    /**
     * The machine Docker builds and runs images on.
     */
    public function imageMachine(): ImageMachine;

    /**
     * Hands what the container printed, its output and errors in the order they came, to the receiver.
     *
     * @param  string  $containerId
     * @param  Closure(string): void  $receive
     * @return void
     */
    public function boundedLogs(string $containerId, Closure $receive): void;

    /**
     * Whether Docker holds an image of this name.
     */
    public function hasImage(string $name): bool;

    /**
     * Has Docker get the image from where its name points, unless it holds it already. A name with a digest gives exactly
     * that image or none.
     *
     * @param  string  $reference
     * @param  int  $seconds
     * @return void
     *
     * @throws ImageFetchFailed when Docker cannot get it within the seconds
     */
    public function fetchImage(string $reference, int $seconds): void;

    /**
     * Starts a container from the image under the name, and returns the running container.
     */
    public function startContainer(ContainerStart $start): Container;

    /**
     * Runs work in a temporary container and removes it when the work finishes.
     *
     * @template TResult
     *
     * @param  ContainerStart  $start
     * @param  Closure(Container): TResult  $work
     * @return TResult
     */
    public function withTemporaryContainer(ContainerStart $start, Closure $work): mixed;

    /**
     * Makes a container that is never started, hands it to the work and removes it when that finishes.
     *
     * @template TResult
     *
     * @param  ContainerStart  $start
     * @param  Closure(string): TResult  $work  given the id of the container
     * @return TResult
     */
    public function withCreatedContainer(ContainerStart $start, Closure $work): mixed;

    /**
     * The container under the name, or with the id, as Docker reports it, running or not, if Docker holds one.
     *
     * @param  string  $name
     * @return Option<ContainerInspection>
     */
    public function inspectNamed(string $name): Option;

    /**
     * Starts a container that was made but never started.
     */
    public function startCreated(string $containerId): void;

    /**
     * The container's last lines of output, at most the number given.
     */
    public function recentLogsOf(string $containerId, int $lineLimit): string;

    /**
     * Whether the container of the id still runs.
     */
    public function isRunning(string $containerId): bool;

    /**
     * Stops the container of the id, giving its process the seconds to end before Docker kills it; a container that is
     * already stopped stays stopped.
     */
    public function stopContainer(string $containerId, int $graceSeconds): void;

    /**
     * Kills the container of the id at once; one that is already stopped or gone stays so.
     */
    public function killContainer(string $containerId): void;

    /**
     * What the container printed so far, its output and its errors in the order they came.
     */
    public function outputOf(string $containerId): string;

    /**
     * What the container printed so far as its output, without its errors, for a program that prints its result there.
     */
    public function standardOutputOf(string $containerId): string;

    /**
     * What the container printed so far as its errors, without its output.
     */
    public function errorsOf(string $containerId): string;

    /**
     * Waits until the container's command ends, at most the seconds given, and returns its exit code.
     */
    public function waitForExit(string $containerId, int $seconds): int;

    /**
     * The exit code of a container that stopped; none while it runs.
     *
     * @param  string  $containerId
     * @return Option<int>
     */
    public function exitCodeOf(string $containerId): Option;

    /**
     * Removes the container of the id, stopping it first when it still runs.
     */
    public function removeContainer(string $containerId): void;

    /**
     * What stands at the path in the container, running or not, as a tar archive Docker reads from outside; none when
     * nothing stands there.
     *
     * @param  string  $containerId
     * @param  string  $path
     * @return Option<StreamInterface>
     */
    public function archiveOf(string $containerId, string $path): Option;

    /**
     * The start of the archive of the path in the container, which holds the entry of the path itself without what a
     * folder holds; none when nothing stands there.
     *
     * @param  string  $containerId
     * @param  string  $path
     * @return Option<StreamInterface>
     */
    public function entryOf(string $containerId, string $path): Option;

    /**
     * Prepares a command to run inside the running container, and returns the run's id.
     */
    public function createExec(string $containerId, ExecStart $start): string;

    /**
     * The text of one file of a running or stopped container, also of what is mounted there; none when there is no
     * such file.
     *
     * @param  string  $containerId
     * @param  string  $path
     * @return Option<string>
     */
    public function fileOf(string $containerId, string $path): Option;

    /**
     * Starts the prepared run with its output attached, and returns the raw stream: frames of an eight-byte header
     * (the stream, then the length) and that many bytes. A read waits at most a second, so it may return no bytes
     * while the run is silent; the stream ends when the run does.
     *
     * @param  string  $execId
     * @return ExecOutput
     *
     * @throws ExecStreamFailed
     */
    public function streamExec(string $execId): ExecOutput;

    /**
     * Starts the prepared run with nothing attached, such as a signal to another run's process group.
     */
    public function runDetachedExec(string $execId): void;

    /**
     * Whether the command still runs inside its container, and its exit code once it ended.
     */
    public function execState(string $execId): ExecState;

    /**
     * How many programs run in the container without those whose command holds the word; none in one that is stopped or
     * gone.
     */
    public function programCountOf(string $containerId, string $leftOut): int;

    /**
     * What the container uses of the machine right now.
     */
    public function containerUsage(string $containerId): ContainerUsageData;

    /**
     * The processors and memory the agent daemon's machine offers.
     */
    public function machineCapacity(): MachineCapacityData;

    /**
     * Every volume that carries the installation's label, also one no container uses.
     *
     * @param  string  $installationId
     * @return list<VolumeInspection>
     */
    public function volumes(string $installationId): array;

    /**
     * Every volume that carries the label of another installation of the journal, such as one that was here before.
     *
     * @param  string  $installationId
     * @return list<VolumeInspection>
     */
    public function volumesOfOthers(string $installationId): array;

    /**
     * How many bytes each volume holds, by its name. Docker measures all of them, which may take minutes; one it could
     * not measure is left out.
     *
     * @return array<string, int>
     */
    public function volumeSizes(): array;

    /**
     * What it keeps of images, build cache and volumes. Docker measures all of it, which may take minutes.
     */
    public function usage(): DockerUsage;

    /**
     * Every volume whose name begins so, with or without a label.
     *
     * @param  string  $prefix
     * @return list<VolumeInspection>
     */
    public function volumesNamed(string $prefix): array;

    /**
     * Makes the empty volume of a reservation, or returns the one it made before; a volume of that name that it did not make is
     * refused.
     *
     * @param  VolumeReservation  $reservation
     * @return VolumeInspection
     *
     * @throws VolumeRefused
     */
    public function ensureVolume(VolumeReservation $reservation): VolumeInspection;

    /**
     * The facts Docker gives about a volume; none when it does not exist.
     *
     * @param  string  $name
     * @return Option<VolumeInspection>
     */
    public function inspectVolume(string $name): Option;

    /**
     * Whether a container, running or stopped, has the volume mounted.
     */
    public function isVolumeInUse(string $name): bool;

    /**
     * Deletes a volume the journal made, once nothing uses it; a volume that is gone already counts as deleted.
     *
     * @param  VolumeRemoval  $removal
     *
     * @throws VolumeRefused when a volume of that name is not the one the journal made
     */
    public function removeVolume(VolumeRemoval $removal): void;
}
