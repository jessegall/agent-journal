<?php

declare(strict_types=1);

namespace App\Http\Layouts\Resolvers;

use App\Engine\SystemBridge\Exceptions\SystemBridgeUnreachable;
use App\Engine\SystemBridge\SystemBridge;
use App\Http\Data\FolderMatchesData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\FolderBrowseRequest;
use Override;

/**
 * The folders under the shared folder whose names hold the words a partial reload sends.
 *
 * @implements PageResolver<FolderMatchesData>
 */
final readonly class FolderMatchesResolver implements PageResolver
{
    /**
     * The words.
     */
    public const string WORDS = 'words';

    public function __construct(private FolderBrowseRequest $request, private SystemBridge $bridge) {}

    /**
     * The matching folders with the lines the picker shows, or why the bridge could not search.
     */
    #[Override]
    public function resolve(): FolderMatchesData
    {
        $words = $this->request->words();
        $home = $this->bridge->homeFolder();

        $noMatchText = __('core.folder_matches.no_match_text', [
            'home' => $home,
            'words' => $words,
        ]);

        try {
            $folders = $this->bridge->search($words);
        } catch (SystemBridgeUnreachable $refusal) {
            return FolderMatchesData::from([
                'words' => $words,
                'folders' => [],
                'label' => $home,
                'noMatchText' => $noMatchText,
                'failure' => $refusal->getMessage(),
            ]);
        }

        return FolderMatchesData::from([
            'words' => $words,
            'folders' => $folders,
            'label' => self::countLineOf(count($folders), $home),
            'noMatchText' => $noMatchText,
        ]);
    }

    /**
     * The line above the matches: how many folders below the shared folder match.
     */
    private static function countLineOf(int $count, string $home): string
    {
        if ($count === 1) {
            return __('core.folder_matches.count_line_of.1_folder_below', ['home' => $home]);
        }

        return __('core.folder_matches.count_line_of.folders_below', [
            'count' => $count,
            'home' => $home,
        ]);
    }
}
