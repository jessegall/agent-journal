<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Projects;

use App\Agents\Enums\AccessType;
use App\Http\Enums\PageData;
use App\Http\LiveValueMarker;
use App\Http\Pages\Projects\Resolvers\GithubAccountDataResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportAttemptDataResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportItemsDataResolver;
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
        private ProjectExportItemsDataResolver $exports,
        private ProjectExportAttemptDataResolver $attempt,
        private GithubAccountDataResolver $github,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function onRequest(): array
    {
        if ($this->gate->denies(AccessType::Create->ability(), Project::class)) {
            return [];
        }

        $projects = [PageData::Projects];
        $exports = $this->inertia->optional($this->exports->resolve(...));
        $attempt = $this->inertia->optional($this->attempt->resolve(...));
        $github = $this->inertia->optional($this->github->resolve(...));

        return [
            'exportItems' => $this->live->markOn($exports, $projects),
            'exportAttempt' => $this->live->markOn($attempt, $projects),
            'githubAccount' => $this->live->markOn($github, [PageData::Accounts]),
        ];
    }
}
