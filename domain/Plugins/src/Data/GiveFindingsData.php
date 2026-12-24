<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\FindingFilter;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Which findings of a check are given to an agent and as what: those a filter leaves, or of these only the ones in the
 * picked files and the picked ones themselves, as one task or as one for each file.
 */
final class GiveFindingsData extends CommandData
{
    /**
     * @param  string  $title
     * @param  string  $agent  the actor who gets it
     * @param  bool  $isPerFile
     * @param  list<string>  $rules
     * @param  Option<string>  $folder
     * @param  Option<string>  $name
     * @param  bool  $isNew
     * @param  list<string>  $paths
     * @param  list<string>  $findings
     */
    public function __construct(
        #[Max(200)]
        public readonly string $title,
        #[Max(191)]
        public readonly string $agent,
        public readonly bool $isPerFile = false,
        #[Max(250)]
        #[ChildValue]
        public readonly array $rules = [],
        #[ChildValue]
        public readonly Option $folder = new None(),
        #[ChildValue]
        public readonly Option $name = new None(),
        public readonly bool $isNew = false,
        #[Max(500)]
        #[ChildValue]
        public readonly array $paths = [],
        #[Max(500)]
        #[ChildValue]
        public readonly array $findings = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string  $agent
     * @param  bool  $isPerFile
     * @param  FindingFilter  $filter
     * @param  list<string>  $paths
     * @param  list<string>  $findings
     * @return static
     */
    public static function new(
        string $title,
        string $agent,
        bool $isPerFile,
        FindingFilter $filter,
        array $paths,
        array $findings,
    ): static {
        return self::validateAndCreate([
            'title' => $title,
            'agent' => $agent,
            'isPerFile' => $isPerFile,
            'rules' => $filter->rules,
            'folder' => $filter->folder,
            'name' => $filter->name,
            'isNew' => $filter->isNew,
            'paths' => $paths,
            'findings' => $findings,
        ]);
    }

    /**
     * The filter the findings are read with.
     */
    public function filter(): FindingFilter
    {
        return new FindingFilter($this->rules, $this->isNew, $this->folder, $this->name);
    }

    /**
     * Whether files or findings were picked, so not all the filter leaves are given.
     */
    public function isPicked(): bool
    {
        return $this->paths !== [] || $this->findings !== [];
    }
}
