<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Projects\Commands\ImportPrivateProject\ImportPrivateProjectCommand;
use App\Projects\PublicRepositories;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's load of a repository through one of their accounts, sent once under its request id; the command
 * judges the address against the account's instance.
 */
final class ImportPrivateProjectRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'requestId' => [
                'required',
                'ulid',
            ],
            'repository' => [
                'required',
                'string',
                'url:https',
                'max:'.PublicRepositories::ADDRESS_MAXIMUM,
            ],
            'integrationAccountId' => [
                'required',
                'ulid',
            ],
        ];
    }

    public function command(): ImportPrivateProjectCommand
    {
        return new ImportPrivateProjectCommand(
            $this->string('requestId')->lower()->toString(),
            $this->string('repository')->trim()->toString(),
            $this->string('integrationAccountId')->lower()->toString(),
        );
    }
}
