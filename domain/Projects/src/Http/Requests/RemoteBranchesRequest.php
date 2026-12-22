<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Http\Resolvers\RemoteBranchesResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The reload of the branch picker of a new project: the remote whose branches it shows.
 */
#[Scoped]
final class RemoteBranchesRequest extends FormRequest
{
    /**
     * The remote typed, without the white space around it.
     */
    public function remote(): string
    {
        return trim($this->string(RemoteBranchesResolver::REMOTE)->toString());
    }

    /**
     * The address holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
