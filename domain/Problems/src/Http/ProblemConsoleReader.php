<?php

declare(strict_types=1);

namespace Domain\Problems\Http;

use App\Http\Contracts\ScrollPageResolver;
use Closure;
use Domain\Problems\Data\ProblemConsoleData;
use Illuminate\Http\Request;
use Inertia\ScrollMetadata;

/**
 * One scrolled read of the problem console, the open problems or a history group, with the pages around it; its
 * cursor travels under the cursor name.
 *
 * @implements ScrollPageResolver<ProblemConsoleData>
 *
 * @deprecated
 */
final readonly class ProblemConsoleReader implements ScrollPageResolver
{
    /**
     * @param  Closure(): ProblemConsoleData  $read
     */
    public function __construct(private Closure $read, private string $cursor, private Request $request) {}

    public static function itemsField(): string
    {
        return 'items';
    }

    public function resolve(): ProblemConsoleData
    {
        return ($this->read)();
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $current = 1;

        if ($this->request->filled($this->cursor)) {
            $current = $this->request->string($this->cursor)->toString();
        }

        return new ScrollMetadata($this->cursor, $page->previous, $page->next, $current);
    }
}
