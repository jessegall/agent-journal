<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Models\ProjectBundle;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Confirms that the branch was fetched into the reader's repository.
 */
#[Scoped]
final class PublishProjectBundleRequest extends ProjectBundleRequest
{
    use ParsesOptionalInput;

    /**
     * Checks the full Git commit of the branch that arrived.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'commit' => [
                'required_without:digest',
                'prohibits:digest',
                'string',
                'regex:/\A(?:[a-f0-9]{40}|[a-f0-9]{64})\z/',
            ],
            'digest' => ['required_without:commit', 'prohibits:commit', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ];
    }

    /**
     * The Git commit the reader has on the returned branch, present for Git transfers.
     *
     * @return Option<string>
     */
    public function commit(): Option
    {
        return $this->optionalString('commit');
    }

    /**
     * The digest the destination verified before installing the ignored files.
     *
     * @return Option<string>
     */
    public function digest(): Option
    {
        return $this->optionalString('digest');
    }

    /**
     * Whether this run may confirm that the branch arrived.
     */
    #[Override]
    protected function isAssigned(ProjectBundle $bundle, string $runId): bool
    {
        return $bundle->reader_run_id === $runId && $bundle->source->isNot(BundleSource::ProjectReturn);
    }
}
