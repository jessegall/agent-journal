<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Support\ServiceUseBag;

/**
 * A complete draft as an automation takes it over: its definition, who made it, who answers for it, and who pressed the
 * button now.
 */
final readonly class DraftedAutomation
{
    /**
     * @param  CreateAutomationData  $data
     * @param  ActionData  $action
     * @param  Actor  $maker
     * @param  Actor  $editor  the last agent that changed it, or else who pressed
     * @param  Actor  $presser
     * @param  Option<string>  $setFrom  the chat an agent worked in while it made the draft for another chat
     * @param  ServiceUseBag  $services  the integrations it uses
     */
    public function __construct(
        public CreateAutomationData $data,
        public ActionData $action,
        public Actor $maker,
        public Actor $editor,
        public Actor $presser,
        public Option $setFrom,
        public ServiceUseBag $services,
    ) {}
}
