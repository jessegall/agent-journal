<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Terminals\Http\Requests\TerminalRequest;
use Domain\Terminals\TerminalBundle;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The bundle's archive, served only under its current digest.
 */
final readonly class ShowTerminalBundleController
{
    public function __construct(private TerminalBundle $bundle) {}

    /**
     * Answers the archive to a request with a linked folder's key; an old or unknown digest is not found.
     */
    public function __invoke(TerminalRequest $request, string $digest): BinaryFileResponse
    {
        $request->servedProject();

        $isOutdated = $this->bundle->digest() !== $digest;

        if ($isOutdated) {
            throw new NotFoundHttpException();
        }

        return new BinaryFileResponse($this->bundle->archivePath(), 200, ['Content-Type' => 'application/x-tar']);
    }
}
