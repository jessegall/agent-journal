<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Engine\Options\Option;
use Domain\Projects\Models\ProjectBundle;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The source's notification that all the parts of its bundle arrived.
 */
#[Scoped]
final class FinishBundleUploadRequest extends ProjectBundleRequest
{
    /**
     * Checks the full Git commit when the source has nothing newer to send.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'reuse' => ['sometimes', 'string', 'regex:/\A(?:[a-f0-9]{40}|[a-f0-9]{64})\z/'],
            'refused' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The exact commit the server already has, when the source confirmed it.
     *
     * @return Option<string>
     */
    public function reuse(): Option
    {
        return Option::fromValue($this->validated('reuse'));
    }

    /**
     * Whether the source could not pack the files.
     */
    public function isRefused(): bool
    {
        return $this->boolean('refused');
    }

    /**
     * Whether this run may finish the upload.
     */
    #[Override]
    protected function isAssigned(ProjectBundle $bundle, string $runId): bool
    {
        return $bundle->source_run_id === $runId;
    }
}
