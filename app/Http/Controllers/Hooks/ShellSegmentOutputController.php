<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Drivers\Contracts\TerminalProcessReports;
use App\Engine\Options\Option;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\ProcessWaitRecorder;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Requests\ShellSegmentOutputRequest;
use Illuminate\Http\Response;

final readonly class ShellSegmentOutputController
{
    /**
     * The header with the most memory the process held until now, as UsedMemoryData reads it.
     */
    private const string MEMORY_HEADER = 'Journal-Memory';

    /**
     * The header with the place in the output where this part begins; empty for the whole end of it.
     */
    private const string FROM_HEADER = 'Journal-Output-From';

    /**
     * The header with how many bytes the process printed until the end of this part.
     */
    private const string SIZE_HEADER = 'Journal-Output-Size';

    public function __construct(
        private ShellSegmentCache $segments,
        private TerminalProcessReports $reports,
        private ProcessWaitRecorder $waits,
    ) {}

    /**
     * Keeps the end of what a background process on a user's machine printed, and the most memory it held, sent with
     * the key made for the process; refuses any other key.
     */
    public function __invoke(ShellSegmentOutputRequest $request, string $segment): Response
    {
        $token = (string) $request->bearerToken();

        if (! $this->segments->acceptsToken($segment, $token)) {
            return new Response(status: Response::HTTP_UNAUTHORIZED);
        }

        if (! $this->isKept($request, $segment)) {
            return new Response(status: Response::HTTP_CONFLICT);
        }

        foreach (UsedMemoryData::fromReport((string) $request->header(self::MEMORY_HEADER)) as $memory) {
            $this->reports->keepMemory($segment, $memory);
        }

        $this->waits->recordFrom($segment, $request->getContent());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Keeps what was sent; it does not when that is a part and the part before it never came.
     */
    private function isKept(ShellSegmentOutputRequest $request, string $segment): bool
    {
        foreach (self::placeIn($request, self::FROM_HEADER) as $from) {
            return $this->reports->addOutput($segment, $request->getContent(), $from);
        }

        $this->reports->keepOutput($segment, $request->getContent(), self::placeIn($request, self::SIZE_HEADER));

        return true;
    }

    /**
     * The place in the output that the header names.
     *
     * @param  ShellSegmentOutputRequest  $request
     * @param  string  $header
     * @return Option<int>
     */
    private static function placeIn(ShellSegmentOutputRequest $request, string $header): Option
    {
        $value = (string) $request->header($header);

        return Option::when(ctype_digit($value), (int) $value);
    }
}
