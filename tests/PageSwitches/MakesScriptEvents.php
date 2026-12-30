<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Scripts\Commands\ApproveScript\ApproveScriptCommand;
use Domain\Scripts\Commands\CompileScript\CompileScriptCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValues\DeleteScriptStoreValuesCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;
use Generator;

/**
 * Makes what happens to a script and to what it keeps happen.
 */
trait MakesScriptEvents
{
    /**
     * A script that gets another name and source, is approved, tested and compiled, and another that is deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function scriptEvents(PageEvent $event): Generator
    {
        $scriptId = $event->idOf('script')->getOrCall(fn (): string => $this->script()->id);

        yield 'a script is made';

        $this->dispatch(new UpdateScriptCommand($scriptId, None::create(), UpdateScriptData::new(name: 'Check')));

        yield 'a script gets another name';

        $source = str_replace(self::GREETING, 'Read it all.', self::SOURCE);

        $this->dispatch(new UpdateScriptCommand($scriptId, None::create(), UpdateScriptData::new(source: $source)));

        yield 'a script gets another source';

        $revisionId = Script::query()->findOrFail($scriptId)->newestRevisions()->firstOrFail()->id;

        $this->dispatch(new ApproveScriptCommand($scriptId, $revisionId));

        yield 'a script is approved';

        $script = Script::query()->findOrFail($scriptId)->asResource();

        $this->testRunOf($script, [$this->greetingCase()]);

        yield 'a script is tried';

        $this->dispatch(new CompileScriptCommand($scriptId));

        yield 'a script is compiled';

        $this->dispatch(new DeleteScriptCommand($this->script()->id));

        yield 'another script is deleted';
    }

    /**
     * A value the script keeps, which is set, changed and deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function scriptStoreValueEvents(PageEvent $event): Generator
    {
        $scriptId = $event->idOf('script')->getOrCall(fn (): string => $this->script()->id);
        $data = SetScriptStoreValueData::new('count', new StoreValueData(1));
        $actorId = $event->actorId();
        $value = $this->dispatch(new SetScriptStoreValueCommand(new Some($scriptId), $actorId, new None(), $data));

        yield 'a script keeps a value';

        $data = SetScriptStoreValueData::new('count', new StoreValueData(2));

        $this->dispatch(new SetScriptStoreValueCommand(new Some($scriptId), $actorId, new Some($value->id), $data));

        yield 'a kept value changes';

        $this->dispatch(new DeleteScriptStoreValueCommand($value->id));

        yield 'a kept value is deleted';
    }

    /**
     * Every value the script of the page keeps is deleted at once.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function scriptStoreClearEvents(PageEvent $event): Generator
    {
        $scriptId = $event->idOf('script')->getOrCall(fn (): string => $this->script()->id);
        $data = SetScriptStoreValueData::new('count', new StoreValueData(1));

        $this->dispatch(new SetScriptStoreValueCommand(new Some($scriptId), $event->actorId(), new None(), $data));

        yield 'a script keeps a value';

        $this->dispatch(new DeleteScriptStoreValuesCommand($scriptId));

        yield 'what a script keeps is deleted';
    }
}
