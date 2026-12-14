<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * A request of a linked machine's script, carrying its folder's key as the bearer value.
 */
final class LinkedFolderRequest extends FormRequest
{
    /**
     * A new transfer names its direction and sends the file list; a read sends nothing.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        if ($this->isMethod('get')) {
            return [];
        }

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
     * The project whose linked folder holds the key; refused when none does.
     */
    public function project(): Project
    {
        $digest = ProjectLink::digestOf((string) $this->bearerToken());

        return Project::query()->linkedByKeyDigest($digest)->option()->getOrThrow(new UnauthorizedHttpException('Bearer'));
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
