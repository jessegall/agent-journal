<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Enums\GitBodyEncoding;
use Domain\Integrations\Enums\GitRead;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Support\GithubRepositories;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The relay a clone reads its repository through: with the one-clone credential of a running clone it passes the two
 * Git reads to GitHub with the owner's token and streams GitHub's answer back; anything else is refused.
 */
final readonly class GithubCloneRelayController
{
    /**
     * The most a clone's request body may hold.
     */
    private const int BODY_LIMIT = 8 * 1024 * 1024;

    /**
     * How much of GitHub's answer is passed on at a time.
     */
    private const int CHUNK_BYTES = 65536;

    public function __construct(private GithubRepositories $repositories) {}

    public function advertisement(Request $request, string $import): Response|StreamedResponse
    {
        if ($request->string('service')->toString() !== 'git-upload-pack') {
            return new Response('', 403);
        }

        return $this->relay($request, $import, GitRead::Advertisement, GitBodyEncoding::Plain);
    }

    public function pack(Request $request, string $import): Response|StreamedResponse
    {
        if (strlen($request->getContent()) > self::BODY_LIMIT) {
            return new Response('', 413);
        }

        $encoding = GitBodyEncoding::tryFrom($request->header('Content-Encoding', ''));

        if ($encoding === null) {
            return new Response('', 415);
        }

        return $this->relay($request, $import, GitRead::Pack, $encoding);
    }

    private function relay(
        Request $request,
        string $importId,
        GitRead $read,
        GitBodyEncoding $encoding,
    ): Response|StreamedResponse {
        $digest = hash('sha256', (string) $request->bearerToken());
        $import = GithubImport::findCloningByDigest($digest);

        if ($import === null || $import->id !== $importId) {
            return new Response('', 401);
        }

        $body = $request->getContent();
        $upstream = $this->repositories->gitRead($import->owningActor(), $import->full_name, $read, $body, $encoding);

        if (! $upstream->successful()) {
            return new Response('', 502);
        }

        $stream = $upstream->toPsrResponse()->getBody();

        $headers = [
            'Content-Type' => $read->accepts(),
            'Cache-Control' => 'no-store',
        ];

        return new StreamedResponse(fn () => $this->pass($stream), 200, $headers);
    }

    private function pass(StreamInterface $body): void
    {
        while (! $body->eof()) {
            echo $body->read(self::CHUNK_BYTES);
            flush();
        }
    }
}
