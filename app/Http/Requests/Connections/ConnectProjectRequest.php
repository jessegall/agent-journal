<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Connections\ConnectionCursors;
use App\Connections\Values\RepositoryQuery;
use Illuminate\Foundation\Http\FormRequest;

final class ConnectProjectRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'attempts' => [
                'nullable',
                'string',
                'max:2048',
            ],
            'bindings' => [
                'nullable',
                'string',
                'max:2048',
            ],
            'repositoryAccount' => [
                'nullable',
                'ulid',
            ],
            'repositorySearch' => [
                'nullable',
                'string',
                'max:200',
            ],
            'return' => [
                'nullable',
                'string',
                'max:2048',
            ],
        ];
    }

    /**
     * The page of this journal that opened Connected projects, so Back leads there: a path that starts with one slash,
     * never another site's address; '' when none was given or it was not such a path.
     */
    public function returnAddress(): string
    {
        $asked = $this->string('return')->toString();
        $isOtherSite = str_starts_with($asked, '//') || str_starts_with($asked, '/\\');

        if (str_starts_with($asked, '/') && ! $isOtherSite) {
            return $asked;
        }

        return '';
    }

    public function repositoryQuery(): RepositoryQuery
    {
        return new RepositoryQuery(
            $this->string('repositoryAccount')->lower()->toString(),
            $this->string('repositorySearch')->trim()->toString(),
        );
    }

    public function cursors(): ConnectionCursors
    {
        $attempts = $this->string('attempts')->toString();
        $bindings = $this->string('bindings')->toString();

        return new ConnectionCursors(
            attempts: $attempts === '' ? null : $attempts,
            bindings: $bindings === '' ? null : $bindings,
        );
    }
}
