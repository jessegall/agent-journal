<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Projects\Commands\ImportProject\ImportProjectCommand;
use App\Projects\PublicRepositories;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's load of a public Git repository, sent once under its request id; the address is judged again by the
 * command, which refuses an unsafe one by its category.
 */
final class ImportProjectRequest extends FormRequest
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
        ];
    }

    public function command(): ImportProjectCommand
    {
        return new ImportProjectCommand(
            $this->string('requestId')->lower()->toString(),
            $this->string('repository')->trim()->toString(),
        );
    }
}
