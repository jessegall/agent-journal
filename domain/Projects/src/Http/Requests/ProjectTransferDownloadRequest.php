<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class ProjectTransferDownloadRequest extends LinkedFolderRequest {}
