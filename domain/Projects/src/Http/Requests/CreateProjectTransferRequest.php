<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Enums\TransferDirection;

/**
 * A linked machine's file list, which starts a transfer in the direction it names.
 */
final class CreateProjectTransferRequest extends LinkedFolderRequest
{
    /**
     * The direction and the file list are always sent.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'direction' => [
                'required',
                'in:send,get',
            ],
            'list' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Which way the files should move.
     */
    public function direction(): TransferDirection
    {
        return TransferDirection::from($this->string('direction')->toString());
    }

    /**
     * The file list the machine's script printed.
     */
    public function fileList(): string
    {
        return $this->string('list')->toString();
    }
}
