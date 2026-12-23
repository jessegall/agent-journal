<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Terminals\Dto\TransferState;
use Domain\Terminals\Menus\TransferMenuReader;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A terminal asking for the screen of one of its project's transfers, or choosing a row of it.
 */
#[Scoped]
abstract class TransferMenuRequest extends TerminalRequest
{
    /**
     * The row and values accepted by the transfer menu.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'button' => ['nullable', 'string', 'max:200'],
            'values' => ['nullable', 'array'],
        ];
    }

    /**
     * Where the transfer the address names stands, among those of the folder's project; not found otherwise.
     */
    final public function transfer(): TransferState
    {
        $transferId = (string) $this->route('transfer');
        $projectId = $this->project()->id;
        $filters = ProjectFilters::all()->only($projectId)->withTransfers($transferId);
        $projects = $this->container->make(ProjectsApi::class);
        $project = $projects->findMany($filters)->get($projectId) ?? throw new NotFoundHttpException();
        $transfer = $project->transferById($transferId)->getOrThrow(new NotFoundHttpException());

        return TransferState::fromTransfer($transfer);
    }

    /**
     * Whether the screen sends the Git history along.
     */
    public function includesHistory(): bool
    {
        return $this->string('values.'.TransferMenuReader::HISTORY)->value() === 'yes';
    }
}
