<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Http\Resolvers\FolderListingResolver;
use Domain\Projects\Http\Resolvers\FolderMatchesResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The reload of the folder picker: the folder it opens and the words it searches for.
 */
#[Scoped]
final class FolderBrowseRequest extends FormRequest
{
    /**
     * The folder to list, or the one given when the reload names none.
     */
    public function folderOr(string $folder): string
    {
        return $this->string(FolderListingResolver::PATH, $folder)->toString();
    }

    /**
     * The words searched for, without the white space around them.
     */
    public function words(): string
    {
        return trim($this->string(FolderMatchesResolver::WORDS)->toString());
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
