<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Reading\ScreenshotSorter;
use App\Engine\Utils\ShownFileHeaderBuilder;
use App\Http\Requests\SettingExtensionScreenshotRequest;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Shows one screenshot of a version of an extension, as its files hold it.
 */
final readonly class ShowExtensionScreenshotController
{
    /**
     * How long a browser may keep it, in seconds: a year, as the files of a version never change.
     */
    private const int BROWSER_SECONDS = 31_536_000;

    /**
     * The picture, sent as the type its content was checked to be, which runs nothing.
     */
    public function __invoke(SettingExtensionScreenshotRequest $request): Response
    {
        $screenshot = $request->screenshot();
        $files = ExtensionFiles::unpack($request->version()->files);

        $caching = [
            'private' => true,
            'max-age' => self::BROWSER_SECONDS,
            'immutable' => true,
        ];

        return new Response($files[ScreenshotSorter::FOLDER.$screenshot->name], Response::HTTP_OK, [
            ...ShownFileHeaderBuilder::of($screenshot->type),
            'Cache-Control' => HeaderUtils::toString($caching, ','),
        ]);
    }
}
