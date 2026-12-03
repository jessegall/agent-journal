<?php

declare(strict_types=1);

namespace App\Http\Middleware\Terminal;

use App\Projects\Models\HostMachineFolder;
use App\Support\Handover\OneTimeCode;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    public function __construct(private OneTimeCode $codes) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->bearerToken();
        $folder = $key === '' ? null : HostMachineFolder::findLinkedByKeyDigest($this->codes->digestOf($key));

        if ($folder === null) {
            return new JsonResponse(['code' => 'unauthenticated'], Response::HTTP_UNAUTHORIZED);
        }

        $request->attributes->set(self::FOLDER, $folder);

        return $next($request);
    }
}
