<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Data\Attributes\Rules\ExternalId;
use App\Projects\Dtos\Support\ProjectCloneRequest;
use App\Projects\Models\ProjectFolder;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

final class ProjectCommandInput extends Data implements RoutineData
{
    public function __construct(
        #[Ulid]
        public readonly string $operationId,
        #[ExternalId('the export folder')]
        public readonly string $exportId,
        public readonly string $relativePath,
        public readonly string|null $credentialGeneration = null,
    ) {}

    public static function forClone(ProjectCloneRequest $request): self
    {
        return self::create($request->exportId, $request->operationId, $request->generation);
    }

    public static function forGit(ProjectFolder $folder): self
    {
        return self::create($folder->export_id, (string) Str::ulid());
    }

    private static function create(string $exportId, string $operationId, string|null $generation = null): self
    {
        return self::from([
            'exportId' => $exportId,
            'operationId' => $operationId,
            'relativePath' => '.',
            'credentialGeneration' => $generation,
        ]);
    }

    public function isClone(): bool
    {
        return $this->credentialGeneration !== null;
    }
}
