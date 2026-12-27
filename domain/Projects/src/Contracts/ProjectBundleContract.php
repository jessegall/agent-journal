<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;

/**
 * The project, branch and progress of a bundle travelling to or from a machine.
 */
interface ProjectBundleContract extends ApiRecord
{
    public string $id { get; }

    public string $projectId { get; }

    public string $sourceRunId { get; }

    public string $readerRunId { get; }

    public string $branch { get; }

    /**
     * @var Option<string>
     */
    public Option $requestedCommit { get; }

    /**
     * @var Option<string>
     */
    public Option $commit { get; }

    /**
     * @var Option<string>
     */
    public Option $knownCommit { get; }

    public BundleSource $source { get; }

    public BundleStatus $status { get; }

    /**
     * @var Option<BundleManifestData>
     */
    public Option $manifest { get; }

    /**
     * The concrete ignored paths when this is a private file transfer.
     *
     * @var list<string>
     */
    public array $privatePaths { get; }

    /**
     * An independent private file transfer that must arrive before the copy starts.
     *
     * @var Option<string>
     */
    public Option $extrasBundleId { get; }

    /**
     * The command chosen when this copy was reserved.
     *
     * @var Option<string>
     */
    public Option $prepareCommand { get; }
}
