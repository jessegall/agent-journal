<?php

declare(strict_types=1);

namespace Domain\Code\Http\Requests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\RecordRequest;
use Domain\Code\Contracts\CodeRequest;
use Domain\Code\Http\Requests\Concerns\AsksForFiles;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of the editor of a project.
 */
#[Scoped]
final class ProjectCodeRequest extends RecordRequest implements CodeRequest
{
    use AsksForFiles;
    use ParsesOptionalInput;

    /**
     * The project the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): ProjectContract
    {
        return once(fn (): ProjectContract => $this->makeApi(ProjectsApi::class)->findOrFailById($this->recordId()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function project(): Option
    {
        return new Some($this->record());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedFromChat(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesPlace(): Option
    {
        return new Some($this->makeApi(ProjectFileReader::class)->folderOf($this->recordId()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(): array
    {
        return $this->pathRules();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'project';
    }
}
