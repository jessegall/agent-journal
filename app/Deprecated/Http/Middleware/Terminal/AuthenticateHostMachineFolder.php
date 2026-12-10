<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Terminal;

use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Resolvers\LinkedFolderProjectResolver;
use App\Deprecated\Projects\Models\HostMachineFolder;
use App\Deprecated\Projects\Models\Project;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admits a call from a linked folder's stub or launcher by the folder key its host machine made: only the key's keyed
 * digest is kept, and a removed folder's key is refused.
 *
 * @deprecated
 */
final readonly class AuthenticateHostMachineFolder
{
    /**
     * The request attribute the admitted folder is kept under.
     */
    public const string FOLDER = 'host_machine_folder';

    public function __construct(
        private OneTimeCode $codes,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $folder = $this->folderOf((string) $request->bearerToken());

        if ($folder === null) {
            return new JsonResponse(['code' => 'unauthenticated'], Response::HTTP_UNAUTHORIZED);
        }

        $request->attributes->set(self::FOLDER, $folder);

        return $next($request);
    }

    /**
     * The linked folder the key belongs to; none without a key or for one the journal does not know.
     */
    private function folderOf(#[SensitiveParameter] string $key): HostMachineFolder|null
    {
        if (! $this->hasKey($key)) {
            return null;
        }

        $digest = $this->codes->digestOf($key);
        $project = LinkedFolderProjectResolver::withKeyDigest($digest)->resolve();

        return $project->map(static fn (Project $linked) => $linked->linkedFolder)->getOrElse(null);
    }

    /** @phpstan-assert-if-true !'' $key */
    private function hasKey(string $key): bool
    {
        return $key !== '';
    }
}
