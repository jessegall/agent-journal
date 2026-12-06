<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Connections;

use App\Http\Handover\OneTimeCode;
use App\Http\Pages\Resolver;
use App\Http\Requests\Connections\RecordProjectExportPathRequest;
use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folder a link command on a machine reports, its code and folder key kept only as their keyed digests.
 *
 * @extends Resolver<RecordProjectExportPathCommand>
 */
#[Scoped]
final class FolderReportResolver extends Resolver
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
