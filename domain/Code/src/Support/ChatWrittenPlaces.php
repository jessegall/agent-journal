<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\WrittenPlaceSource;
use Domain\Chat\Data\WrittenPlaceData;
use Override;

/**
 * The lines of code a message quotes, as links that open the editor there.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatWrittenPlaces implements WrittenPlaceSource
{
    /**
     * The line that names the lines, and under it the opening of their code, which says where they stand.
     */
    private const string QUOTED = '/^(?<line>[^\n]+)\n\n`{3,}[a-z0-9+#-]* lines=(?<first>\d{1,7})(?:-(?<last>\d{1,7}))? '
        .'(?<type>project|chat)=(?<id>[0-9a-z]+)(?<folder> folder=project)? file=(?<file>\S+)$/m';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function placesIn(string $body): array
    {
        preg_match_all(self::QUOTED, $body, $found, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $places = [];

        foreach ($found as $quoted) {
            $path = rawurldecode((string) $quoted['file']);

            if (str_contains((string) $quoted['line'], $path)) {
                $places[] = self::placeOf($quoted, $path);
            }
        }

        return $places;
    }

    /**
     * The link to the quoted lines, named by the file and its line numbers.
     *
     * @param  array<array-key, string|null>  $quoted
     * @param  string  $path
     * @return WrittenPlaceData
     */
    private static function placeOf(array $quoted, string $path): WrittenPlaceData
    {
        $first = (string) $quoted['first'];
        $last = Option::fromValue($quoted['last'])->getOrElse($first);
        $label = self::labelOf(basename($path), $first, $last);
        $address = self::addressOf($quoted, $path);
        $numbers = implode('-', array_unique([$first, $last]));

        return new WrittenPlaceData((string) $quoted['line'], $label, "{$address}#L{$numbers}");
    }

    /**
     * The file name with its one line or its range of lines.
     */
    private static function labelOf(string $name, string $first, string $last): string
    {
        $parameters = [
            'path' => $name,
            'first' => $first,
            'last' => $last,
        ];

        if ($first === $last) {
            return __('code.frontend.lines.one', $parameters);
        }

        return __('code.frontend.lines.range', $parameters);
    }

    /**
     * The address of the file in the editor the quote was taken from.
     *
     * @param  array<array-key, string|null>  $quoted
     * @param  string  $path
     * @return string
     */
    private static function addressOf(array $quoted, string $path): string
    {
        $id = (string) $quoted['id'];
        $parameters = ['path' => $path];

        foreach (Option::fromValue($quoted['folder']) as $folder) {
            $parameters['folder'] = 'project';
        }

        if ($quoted['type'] === 'chat') {
            $parameters['inbox'] = $id;

            return route('code.chat', $parameters, false);
        }

        $parameters['project'] = $id;

        return route('code.project', $parameters, false);
    }
}
