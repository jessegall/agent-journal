<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Projects\Models\ProjectTransfer;
use Domain\Terminals\Menus\TransferMenuReader;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A terminal asking for the screen of one of its project's transfers, or choosing a row of it.
 */
final class TransferMenuRequest extends TerminalRequest
{
    /**
     * A choice names the row; the screen's values come back with it.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'button' => [
                'nullable',
                'string',
                'max:200',
            ],
            'values' => [
                'nullable',
                'array',
            ],
        ];
    }

    /**
     * The transfer the address names, among those of the folder's project; not found otherwise.
     */
    public function transfer(): ProjectTransfer
    {
        $project = $this->project();
        $transferId = (string) $this->route('transfer');

        if (! $project->hasTransfer($transferId)) {
            throw new NotFoundHttpException();
        }

        return $project->getTransfer($transferId);
    }

    /**
     * The row chosen.
     */
    public function button(): string
    {
        return $this->string('button')->value();
    }

    /**
     * Whether the screen sends the Git history along.
     */
    public function includesHistory(): bool
    {
        return $this->string('values.'.TransferMenuReader::HISTORY)->value() === 'yes';
    }
}
