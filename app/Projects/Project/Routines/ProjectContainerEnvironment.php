<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines;

use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerAddress;
use App\Projects\Contracts\ProjectCloneAccess;

final readonly class ProjectContainerEnvironment
{
    public const string ROOT = 'journal.project-root';

    public const string OPERATION = 'journal.project-operation';

    public const string GENERATION = 'journal.clone-generation';

    public function __construct(private ProjectCloneAccess $clones, private AgentContainerAddress $address) {}

    public function forStart(ContainerStart $start): ContainerStart
    {
        $root = $start->labels[self::ROOT] ?? null;

        if ($root === null) {
            return $start;
        }

        $start = $start->withEnvironmentEntry('EXPORT_ROOT', $root);
        $generation = $start->labels[self::GENERATION] ?? null;

        if ($generation === null) {
            return $start;
        }

        $access = $this->clones->authorization($start->labels[self::OPERATION], $generation);

        return $start
            ->withEnvironmentEntry('CLONE_URL', $this->address->urlFor($access->relayPath))
            ->withEnvironmentEntry('CLONE_AUTHORIZATION', $access->header)
            ->withEnvironmentEntry('ORIGIN_URL', $access->origin);
    }
}
