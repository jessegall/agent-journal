<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Setups;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The repository picked on a setup's repository step, with the revision of the run the page shows.
 *
 * @deprecated
 */
#[Scoped]
final class ChooseSetupRepositoryRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'revision' => [
                'required',
                'integer',
                'min:1',
            ],
            'repositoryId' => [
                'required',
                'string',
                'regex:/^[0-9]{1,20}$/',
            ],
            'fullName' => [
                'required',
                'string',
                'max:200',
                'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/',
            ],
        ];
    }

    public function revision(): int
    {
        return $this->integer('revision');
    }

    public function repositoryId(): string
    {
        return $this->string('repositoryId')->toString();
    }

    public function fullName(): string
    {
        return $this->string('fullName')->toString();
    }
}
