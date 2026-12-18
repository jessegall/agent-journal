<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Middleware;

use App\Engine\Options\Option;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses with 406 a screen that holds a section the journal command did not list among those it draws, so the command
 * requests an update instead of drawing half a screen; a command that lists none gets every screen, and an action
 * passes.
 */
final readonly class UndrawableScreenMiddleware
{
    /**
     * The header the journal command lists the sections it draws in, apart by commas.
     */
    private const string DRAWN_SECTIONS_HEADER = 'Journal-Screen-Sections';

    /**
     * Answers the screen, or 406 with the sections the command cannot draw.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $missing = self::missingSectionsOf($request, $response);

        if ($missing === []) {
            return $response;
        }

        return new JsonResponse(['missing' => $missing], Response::HTTP_NOT_ACCEPTABLE);
    }

    /**
     * The sections of the screen the command did not list as drawable; none when it listed nothing or the answer is no
     * screen.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return list<string>
     */
    private static function missingSectionsOf(Request $request, Response $response): array
    {
        if (! $response instanceof JsonResponse) {
            return [];
        }

        $drawable = self::drawableSectionsOf($request);

        if ($drawable === []) {
            return [];
        }

        $used = self::usedSectionsOf($response);
        $missing = array_diff($used, $drawable);

        return array_values($missing);
    }

    /**
     * The sections the command listed as drawable; none when it listed nothing.
     *
     * @param  Request  $request
     * @return list<string>
     */
    private static function drawableSectionsOf(Request $request): array
    {
        $listed = (string) $request->header(self::DRAWN_SECTIONS_HEADER);

        if (Option::fromValue($listed)->isEmpty()) {
            return [];
        }

        $names = explode(',', $listed);

        return array_map(trim(...), $names);
    }

    /**
     * The type of every section of the screen; none for an answer that is an action, not a screen.
     *
     * @param  JsonResponse  $response
     * @return list<string>
     */
    private static function usedSectionsOf(JsonResponse $response): array
    {
        $body = $response->getData(true);
        $isScreen = array_key_exists('sections', $body);

        if (! $isScreen) {
            return [];
        }

        return array_column($body['sections'], 'type');
    }
}
