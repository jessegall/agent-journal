<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use Domain\Artifacts\Http\Requests\DownloadArtifactRequest;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\SourceFile;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Saves the source of one version as one text file.
 */
#[Policy(Artifact::class, Authorize::Read)]
final readonly class DownloadArtifactController
{
    public function __construct(private SourceFile $file, private ResponseFactory $responses) {}

    /**
     * The file, written one file of the version at a time.
     */
    public function __invoke(DownloadArtifactRequest $request): StreamedResponse
    {
        $artifact = $request->record();
        $number = $request->versionNumber();
        $slug = Str::of($artifact->title)->slug()->whenEmpty(static fn (): string => "artifact-{$artifact->number}");
        $name = "{$slug}-v{$number}.txt";

        return $this->responses->streamDownload(
            fn () => $this->file->write($artifact, $number),
            $name,
            ['Content-Type' => 'text/plain; charset=UTF-8'],
        );
    }
}
