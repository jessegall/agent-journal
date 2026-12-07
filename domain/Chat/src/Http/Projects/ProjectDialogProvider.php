<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Projects;

use App\Agents\Enums\AccessType;
use App\Http\LiveValueMarker;
use App\Http\Pages\Projects\Resolvers\GithubAccountResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportAttemptResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportItemsResolver;
use App\Projects\Models\Project;
use Illuminate\Contracts\Auth\Access\Gate;
use Inertia\ResponseFactory;

/**
 * Supplies the Add project dialog to pages that do not already list projects and folders.
 */
final readonly class ProjectDialogProvider
{
    public function __construct(
        private ResponseFactory $inertia,
        private LiveValueMarker $live,
        private Gate $gate,
        private ProjectExportItemsResolver $exports,
        private ProjectExportAttemptResolver $attempt,
        private GithubAccountResolver $github,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function onRequest(): array
    {
        if ($this->gate->denies(AccessType::Create->ability(), Project::class)) {
            return [];
        }

        return [
            'exportItems' => $this->live->mark($this->inertia->optional($this->exports->resolve(...))),
            'exportAttempt' => $this->live->mark($this->inertia->optional($this->attempt->resolve(...))),
            'githubAccount' => $this->live->mark($this->inertia->optional($this->github->resolve(...))),
        ];
    }
}
