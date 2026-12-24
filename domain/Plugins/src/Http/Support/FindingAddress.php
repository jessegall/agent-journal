<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Dto\FindingFilter;
use Illuminate\Http\Request;

/**
 * What the address of a page with findings names: the filter, how they are shown, and which one is open. Every page
 * writes it the same way, so the filter goes along from one to the next.
 */
final readonly class FindingAddress
{
    /**
     * The name of the rules the findings are narrowed to.
     */
    public const string RULE = 'rule';

    /**
     * The name of the folder they are narrowed to.
     */
    public const string FOLDER = 'folder';

    /**
     * The name of the part of a file name they are narrowed to.
     */
    public const string NAME = 'name';

    /**
     * The name that narrows them to the new ones.
     */
    public const string ONLY_NEW = 'new';

    /**
     * The name of how they are shown.
     */
    private const string VIEW = 'view';

    /**
     * The view that lists the files.
     */
    private const string BY_FILE = 'files';

    /**
     * The name of the finding that is open in its code.
     */
    private const string AT = 'at';

    /**
     * The name of the file whose findings are listed.
     */
    private const string OPENED = 'opened';

    /**
     * The name of how many files are listed.
     */
    private const string SHOWN = 'shown';

    /**
     * How many files a page lists at first, and how many more each time.
     */
    private const int FILES_SHOWN = 100;

    /**
     * The most files a page lists.
     */
    private const int FILES_LIMIT = 3000;

    public function __construct(private Request $request) {}

    /**
     * The filter the request names.
     */
    public static function filterIn(Request $request): FindingFilter
    {
        $rules = array_filter(array_filter($request->array(self::RULE), is_string(...)));
        $folder = Option::fromValue($request->string(self::FOLDER)->toString());
        $name = Option::fromValue($request->string(self::NAME)->trim()->toString());

        return new FindingFilter(array_values(array_unique($rules)), $request->boolean(self::ONLY_NEW), $folder, $name);
    }

    /**
     * The filter the address names.
     */
    public function filter(): FindingFilter
    {
        return self::filterIn($this->request);
    }

    /**
     * Whether the findings are listed by file.
     */
    public function isByFile(): bool
    {
        return $this->request->string(self::VIEW)->toString() === self::BY_FILE;
    }

    /**
     * The id of the finding that is open; none when the address names none.
     *
     * @return Option<string>
     */
    public function openedFinding(): Option
    {
        return Option::fromValue($this->request->string(self::AT)->toString());
    }

    /**
     * The path of the file whose findings are listed; none when the address names none.
     *
     * @return Option<string>
     */
    public function openedFile(): Option
    {
        return Option::fromValue($this->request->string(self::OPENED)->toString());
    }

    /**
     * How many files the page lists.
     */
    public function filesShown(): int
    {
        return min(max(self::FILES_SHOWN, $this->request->integer(self::SHOWN)), self::FILES_LIMIT);
    }
}
