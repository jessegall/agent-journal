<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Data\ShippedModelListData;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\DriverReleaseLog;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;

/**
 * The models of the Codex agents run on now: the newest version of each family, from the names that ship with the
 * journal and those a newer Codex lists itself.
 */
#[Scoped]
final class ModelReader
{
    public function __construct(
        private readonly DriverReleaseLog $releases,
        private readonly ShippedModelListData $shipped,
    ) {}

    /**
     * The newest model of each family, the default first and the families that came later last.
     *
     * @return list<DriverModel>
     */
    public function models(): array
    {
        return array_map(self::modelOf(...), array_values($this->newestByFamily()));
    }

    /**
     * The model of the name, or the newest of its family for a name an earlier Codex had.
     *
     * @param  string  $name
     * @return Option<DriverModel>
     */
    public function find(string $name): Option
    {
        return $this->findListed($name)->map(self::modelOf(...));
    }

    /**
     * How many tokens the context of the model holds; none when Codex did not list that.
     *
     * @param  string  $name
     * @return Option<int>
     */
    public function contextWindowOf(string $name): Option
    {
        return $this->findListed($name)->flatMap(static fn (ListedModel $model): Option => $model->contextWindow);
    }

    /**
     * The newest model of the family of the name.
     *
     * @param  string  $name
     * @return Option<ListedModel>
     */
    private function findListed(string $name): Option
    {
        return ListedModel::named($name)
            ->flatMap(
                fn (ListedModel $model): Option => Option::fromArraysValue($this->newestByFamily(), $model->family),
            );
    }

    /**
     * The model as the journal ships it, or else as Codex lists it.
     */
    private static function modelOf(ListedModel $listed): DriverModel
    {
        return Model::tryFrom($listed->key()) ?? $listed;
    }

    /**
     * The newest model of each family, under the family's name.
     *
     * @return array<string, ListedModel>
     */
    private function newestByFamily(): array
    {
        return once($this->readNewestByFamily(...));
    }

    /**
     * The newest model of each family among those the journal ships and those Codex lists.
     *
     * @return array<string, ListedModel>
     */
    private function readNewestByFamily(): array
    {
        $newest = [];
        $listed = $this->releases->currentModels(CodexAccountProvider::KEY);

        foreach ([...$this->shipped->models, ...$listed] as $name) {
            foreach (ListedModel::named($name) as $model) {
                $known = $newest[$model->family] ?? $model;

                $newest[$model->family] = $model->isNewerThan($known) ? $model : $known;
            }
        }

        return $newest;
    }
}
