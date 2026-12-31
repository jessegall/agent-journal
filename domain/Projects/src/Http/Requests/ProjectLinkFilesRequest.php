<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Engine\Options\Option;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * A request of the program that is about to read a linked folder.
 */
#[Scoped]
final class ProjectLinkFilesRequest extends LinkedFolderRequest
{
    private const int KEY_LENGTH = 64;

    /**
     * The folder whose key the request carries; none while that link has no folder yet.
     *
     * @return Option<LinkedFolder>
     */
    public function folder(): Option
    {
        $digest = ProjectLink::digestOf((string) $this->bearerToken());

        return $this->project()->folderOfKey($digest);
    }

    /**
     * What names the folder the program reads: this one, or a copy of it.
     */
    public function folderKey(): string
    {
        return (string) $this->string('folder');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(): array
    {
        return ['folder' => ['required', 'string', 'size:'.self::KEY_LENGTH]];
    }
}
