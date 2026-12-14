<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A repository import as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class RepositoryImportResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $accountId
     * @param  string  $repository
     * @param  string  $folder
     * @param  RepositoryImportStatus  $status
     * @param  string  $branch
     * @param  string  $commit
     * @param  int  $attempt
     * @param  Option<string>  $projectId
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        #[Ulid]
        public readonly string $accountId,
        public readonly string $repository,
        public readonly string $folder,
        public readonly RepositoryImportStatus $status,
        public readonly string $branch,
        public readonly string $commit,
        public readonly int $attempt,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $projectId,
    ) {}

    /**
     * The notice that says the clone has started.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('integrations.repository_import_resource.action_notice', ['repository' => $this->repository]);
    }
}
