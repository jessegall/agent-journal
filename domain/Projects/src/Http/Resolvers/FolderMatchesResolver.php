<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\Options\Some;
use App\Engine\SystemBridge\Contracts\SystemBridge;
use App\Engine\SystemBridge\Exceptions\SystemBridgeUnreachable;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Data\FolderMatchesData;
use Domain\Projects\Dto\FoundFolders;
use Domain\Projects\Http\Requests\FolderBrowseRequest;
use Override;

/**
 * The folders under the shared folder whose names hold the words a partial reload sends.
 *
 * @implements PageResolver<FolderMatchesData>
 */
final readonly class FolderMatchesResolver implements PageResolver
{
    public const string WORDS = 'words';

    public function __construct(private FolderBrowseRequest $request, private SystemBridge $bridge) {}

    /**
     * The matching folders with the lines the picker shows, or why the bridge could not search.
     */
    #[Override]
    public function resolve(): FolderMatchesData
    {
        $words = $this->request->words();

        $noMatchText = __('projects.folder_matches.no_match_text', [
            'home' => $this->bridge->homeFolder(),
            'words' => $words,
        ]);

        return FolderMatchesData::from([
            'words' => $words,
            'noMatchText' => $noMatchText,
            ...get_object_vars($this->foundFor($words)),
        ]);
    }

    /**
     * The matching folders with the line above them, or why the bridge could not search.
     *
     * @param  string  $words
     * @return FoundFolders
     */
    private function foundFor(string $words): FoundFolders
    {
        $label = $this->bridge->homeFolder();

        try {
            $folders = $this->bridge->search($words);
        } catch (SystemBridgeUnreachable $refusal) {
            return new FoundFolders($label, failure: new Some($refusal->getMessage()));
        }

        return new FoundFolders(self::countLineOf(count($folders), $label), $folders);
    }

    /**
     * The line above the matches: how many folders below the shared folder match.
     */
    private static function countLineOf(int $count, string $home): string
    {
        if ($count === 1) {
            return __('projects.folder_matches.count_line_of.1_folder_below', ['home' => $home]);
        }

        return __('projects.folder_matches.folders_below', [
            'count' => $count,
            'home' => $home,
        ]);
    }
}
