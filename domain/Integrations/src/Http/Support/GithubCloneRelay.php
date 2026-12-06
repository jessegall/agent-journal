<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Enums\GitBodyEncoding;
use Domain\Integrations\Enums\GitRead;
use Domain\Integrations\Exceptions\GitRelayRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Domain\Integrations\Support\GithubRepositoryReader;
use Domain\Integrations\Support\GitResponseStream;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Passes a running clone's two Git reads to GitHub with the owner's token and streams GitHub's answer back; any other
 * read, or a read without the clone's credential, is refused.
 */
final readonly class GithubCloneRelay
{
    /**
     * The most a clone's request body may hold.
     */
    private const int BODY_LIMIT = 8 * 1024 * 1024;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private GithubImportResolver $import,

        // ----------[ Dependencies ]----------

        private GithubRepositoryReader $repositories,

    ) {}

    /**
     * @throws GitRelayRefused
     */
    public function advertisement(Request $request, string $importId): StreamedResponse
    {
        if ($request->string('service')->toString() !== 'git-upload-pack') {
            throw GitRelayRefused::serviceNotAllowed();
        }

        return $this->relay($request, $importId, GitRead::Advertisement, GitBodyEncoding::Plain);
    }

    /**
     * @throws GitRelayRefused
     */
    public function pack(Request $request, string $importId): StreamedResponse
    {
        if (strlen($request->getContent()) > self::BODY_LIMIT) {
            throw GitRelayRefused::bodyTooLarge(self::BODY_LIMIT);
        }

        $encoding = GitBodyEncoding::tryFrom($request->header('Content-Encoding', ''))
            ?? throw GitRelayRefused::encodingUnknown();

        return $this->relay($request, $importId, GitRead::Pack, $encoding);
    }

    /**
     * @throws GitRelayRefused
     */
    private function relay(
        Request $request,
        string $importId,
        GitRead $read,
        GitBodyEncoding $encoding,
    ): StreamedResponse {
        $import = $this->cloningImport($request, $importId);
        $body = $request->getContent();
        $upstream = $this->repositories->gitRead($import->owningActor(), $import->full_name, $read, $body, $encoding);

        if (! $upstream->successful()) {
            throw GitRelayRefused::upstreamFailed();
        }

        return GitResponseStream::of($upstream, $read);
    }

    /**
     * @throws GitRelayRefused when no running clone of the import holds the request's credential
     */
    private function cloningImport(Request $request, string $importId): GithubImport
    {
        $digest = hash('sha256', (string) $request->bearerToken());
        $found = $this->import->cloningByDigest($digest)->optional()->resolve();

        if ($found->isEmpty()) {
            throw GitRelayRefused::notCloning();
        }

        $import = $found->get();

        if ($import->id !== $importId) {
            throw GitRelayRefused::notCloning();
        }

        return $import;
    }
}
