<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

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
    public function __construct(private readonly DriverReleaseLog $releases) {}

    /**
     * The newest model of each family, the default first and the families that came later last.
     *
     * @return list<DriverModel>
     */
    public function models(): array
    {
        return array_values($this->newestByFamily());
    }

    /**
     * The model of the name, or the newest of its family for a name an earlier Codex had.
     *
     * @param  string  $name
     * @return Option<DriverModel>
     */
    public function find(string $name): Option
    {
        $family = ListedModel::named($name)->map(static fn (ListedModel $model): string => $model->family);

        return $family->flatMap(fn (string $key): Option => Option::fromValue($this->newestByFamily()[$key] ?? null));
    }

    /**
     * The newest model of each family, under the family's name.
     *
     * @return array<string, DriverModel>
     */
    private function newestByFamily(): array
    {
        return once($this->readNewestByFamily(...));
    }

    /**
     * The newest model of each family among those the journal ships and those Codex lists.
     *
     * @return array<string, DriverModel>
     */
    private function readNewestByFamily(): array
    {
        $newest = [];
        $shipped = array_column(Model::cases(), 'value');
        $listed = $this->releases->currentModels(CodexAccountProvider::KEY);

        foreach ([...$shipped, ...$listed] as $name) {
            foreach (ListedModel::named($name) as $model) {
                $known = $newest[$model->family] ?? $model;

                $newest[$model->family] = $model->isNewerThan($known) ? $model : $known;
            }
        }

        return array_map(
            static fn (ListedModel $model): DriverModel => Model::tryFrom($model->key()) ?? $model,
            $newest,
        );
    }
}
