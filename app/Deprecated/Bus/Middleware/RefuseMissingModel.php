<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Projects\Exceptions\ModelMissing;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Support\Resolver\Exceptions\ScopedModelMissing;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Answers a row a model could not find as the command's refusal: the record does not exist or is not available to the
 * actor, worded the same either way, so models never know about commands.
 *
 * @deprecated
 */
final readonly class RefuseMissingModel implements CommandMiddleware
{
    public function handle(CommandCall $call, Closure $next): mixed
    {
        try {
            return $next($call);
        } catch (ModelMissing $missing) {
            throw RecordUnavailable::forMissing($missing);
        } catch (ScopedModelMissing $missing) {
            throw RecordUnavailable::inScope($missing->model);
        } catch (ModelNotFoundException $missing) {
            throw RecordUnavailable::forNotFound($missing);
        }
    }
}
