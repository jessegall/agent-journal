<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use App\Engine\Bus\Command;
use App\Engine\Dispatching\JournalWorker;
use App\Engine\Domains\DomainModel;
use App\Engine\States\ActorState;
use Attribute;
use Laravel\Mcp\Server\Tool;

/**
 * Names every class a domain adds to the journal, each kind in the order it is read; a kind left out has none.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Registers
{
    /**
     * @param  array<string, class-string<DomainModel>>  $models  the roots the domain offers as records, and the children a link may name, by the short word that names their type
     * @param  list<class-string<Command>>  $commands  the bus finds each one's handler beside it, <Verb><Model>Handler
     * @param  list<class-string<Tool>>  $tools
     * @param  list<class-string<ActorState>>  $states  the roots among them
     * @param  list<class-string>  $pages  the pages and the child screens it adds to other pages
     * @param  list<class-string>  $extensions  the classes it adds to the parts of others, whatever their interface
     * @param  list<class-string>  $disables  what it takes out of the journal while it runs: a domain, with those that require it, or one page, tool, listener or extension of another
     * @param  list<class-string<JournalWorker>>  $dispatchers  each told by the engine when work waits for it
     */
    public function __construct(
        public array $models = [],
        public array $commands = [],
        public array $tools = [],
        public array $states = [],
        public array $pages = [],
        public array $extensions = [],
        public array $disables = [],
        public array $dispatchers = [],
    ) {}
}
