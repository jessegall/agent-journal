<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Shell\Models\Process;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

/**
 * The request of a page that shows how far running processes are, with the ids of those on it.
 */
#[Scoped]
final class ProcessProgressRequest extends FormRequest
{
    /**
     * The processes on the page that the viewer may see, without what they printed.
     *
     * @return Collection<int, Process>
     */
    public function processes(): Collection
    {
        $processes = Process::query()->withoutOutput()->withMachineRuns()->whereKey($this->validated('processes'));

        $this->container->make(UserPermissions::class)->limitToViewer($processes, Process::class, $this->viewer());

        return $processes->get()->toBase();
    }

    /**
     * The id of the user whose page asks.
     */
    public function viewerId(): string
    {
        return $this->viewer()->actorId();
    }

    /**
     * The user whose page asks.
     */
    private function viewer(): Actor
    {
        return $this->container->make(CurrentActor::class)->actor();
    }

    /**
     * The ids of those whose card is open, which shows what they print.
     *
     * @return list<string>
     */
    public function openIds(): array
    {
        return array_values((array) $this->validated('open'));
    }

    /**
     * The ids, no more than a page shows.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'processes' => ['required', 'array', 'max:100'],
            'processes.*' => ['string', 'ulid'],
            'open' => ['array', 'max:20'],
            'open.*' => ['string', 'ulid'],
        ];
    }
}
