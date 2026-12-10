<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One project folder the installation exports: its id, the folder on the machine and where the agent daemon sees it.
 *
 * @deprecated
 */
final class ProjectExport extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $hostPath,
        public readonly string $daemonPath,
    ) {}
}
