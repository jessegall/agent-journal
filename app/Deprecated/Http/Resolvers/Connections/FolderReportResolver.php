<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Connections;

use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Requests\Connections\RecordProjectExportPathRequest;
use App\Deprecated\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folder a link command on a machine reports, its code and folder key kept only as their keyed digests.
 *
 * @extends AbstractResolver<RecordProjectExportPathCommand>
 */
#[Scoped]
final class FolderReportResolver extends AbstractResolver
{
    public function __construct(
        private readonly RecordProjectExportPathRequest $request,
        private readonly OneTimeCode $codes,
    ) {}

    protected function resolveValue(): RecordProjectExportPathCommand
    {
        $digest = $this->codes->digestOf($this->request->code());
        $keyDigest = $this->folderKeyDigest();
        $path = $this->request->path();

        return new RecordProjectExportPathCommand($digest, $path, $this->request->hostMachineName(), $keyDigest);
    }

    /**
     * The digest of the folder key the report carries; none when it carries no key.
     */
    private function folderKeyDigest(): string|null
    {
        $folderKey = $this->request->folderKey();

        if ($folderKey === null) {
            return null;
        }

        return $this->codes->digestOf($folderKey);
    }
}
