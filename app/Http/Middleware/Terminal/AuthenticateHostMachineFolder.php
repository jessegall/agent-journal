<?php

declare(strict_types=1);

namespace App\Http\Middleware\Terminal;

use App\Http\Handover\OneTimeCode;
use App\Projects\Models\HostMachineFolder;
use App\Resolvers\Projects\HostMachineFolderResolver;
use App\Support\Resolver\Attributes\Resolver;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admits a call from a linked folder's stub or launcher by the folder key its host machine made: only the key's keyed
 * digest is kept, and a removed folder's key is refused.
 */
final readonly class AuthenticateHostMachineFolder
{
    /**
     * The request attribute the admitted folder is kept under.
     */
    public const string FOLDER = 'host_machine_folder';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private HostMachineFolderResolver $folder,

        // ----------[ Dependencies ]----------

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
        if ($key === '') {
            return null;
        }

        return $this->folder->linkedByKeyDigest($this->codes->digestOf($key))->optional()->resolve()->getOrElse(null);
    }
}
