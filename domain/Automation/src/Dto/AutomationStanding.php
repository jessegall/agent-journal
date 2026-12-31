<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;

/**
 * What everyone who sees an automation reads of it: how it stands, who made it and what the viewer may decide.
 */
final readonly class AutomationStanding
{
    /**
     * @param  string  $id
     * @param  int  $number
     * @param  string  $title
     * @param  string  $status
     * @param  bool  $isOn
     * @param  bool  $needsSomeone
     * @param  int  $version
     * @param  string  $updateHref
     * @param  string  $href
     * @param  PageActionData  $delete
     * @param  bool  $hasReview
     * @param  Option<PageActionData>  $approve
     * @param  Option<PageActionData>  $decline
     * @param  Option<string>  $madeBy
     */
    public function __construct(
        public string $id,
        public int $number,
        public string $title,
        public string $status,
        public bool $isOn,
        public bool $needsSomeone,
        public int $version,
        public string $updateHref,
        public string $href,
        public PageActionData $delete,
        public bool $hasReview,
        public Option $approve = new None(),
        public Option $decline = new None(),
        public Option $madeBy = new None(),
    ) {}
}
