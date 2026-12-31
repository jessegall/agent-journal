<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use Domain\Machines\Data\EnrollMachineData;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Data\MachineRoomReportData;
use Domain\Machines\Data\MachineTwiceData;
use Domain\Machines\Enums\ServiceReportType;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;

/**
 * One report of the connection service.
 */
#[Scoped]
final class RecordServiceReportRequest extends ConnectionServiceRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ServiceReportType::class)],
            'machine' => ['exclude_if:type,enrolled', 'exclude_if:type,alive', 'required', 'string', 'size:26'],
            'meeting' => ['exclude_unless:type,enrolled', 'required', 'string', 'size:26'],
            'at' => ['exclude_unless:type,gone', 'required', 'integer', 'min:0'],
            'hello' => ['exclude_unless:type,connected', 'required', 'array'],
            'event' => ['exclude_unless:type,event', 'required', 'array'],
        ];
    }

    /**
     * What happened.
     */
    public function type(): ServiceReportType
    {
        return ServiceReportType::from($this->validated('type'));
    }

    /**
     * The machine it is about; empty for one that no machine is named by.
     */
    public function machine(): string
    {
        return (string) $this->validated('machine');
    }

    /**
     * The line an unknown machine gave the code of.
     */
    public function meeting(): string
    {
        return (string) $this->validated('meeting');
    }

    /**
     * Since when a machine is away.
     */
    public function at(): int
    {
        return (int) $this->validated('at');
    }

    /**
     * The one request of an unknown machine.
     */
    public function enrollment(): EnrollMachineData
    {
        return EnrollMachineData::of([
            'key' => $this->input('key'),
            'name' => $this->input('name'),
            'places' => $this->input('places'),
            'memoryBytes' => $this->input('memory_bytes'),
            'diskBytes' => $this->input('disk_bytes'),
            'door' => $this->input('door'),
            'caller' => $this->input('caller'),
            'protocol' => $this->input('protocol', 1),
        ]);
    }

    /**
     * What a known machine sent about itself.
     */
    public function connection(): MachineConnectionData
    {
        $meeting = $this->input('hello.meeting');
        $refused = $this->input('hello.update_refused');

        return MachineConnectionData::validateAndCreate([
            'door' => $this->input('door'),
            'caller' => $this->input('caller'),
            'version' => $this->input('hello.version'),
            'protocol' => $this->input('hello.protocol'),
            'system' => $this->input('hello.system'),
            'docker' => $this->input('hello.docker'),
            'places' => $this->input('hello.places'),
            'memoryBytes' => $this->input('hello.memory_bytes'),
            'diskBytes' => $this->input('hello.disk_bytes'),
            'updateRefused' => $refused,
            'hasYes' => is_string($meeting) && filled($meeting),
            'clock' => $this->input('hello.clock'),
            'attended' => $this->input('hello.attended'),
            'byItself' => $this->input('hello.by_itself'),
            'heardAt' => $this->input('heard_at'),
        ]);
    }

    /**
     * Where the refused second program came from.
     */
    public function second(): MachineTwiceData
    {
        return MachineTwiceData::validateAndCreate([
            'door' => $this->input('door'),
            'caller' => $this->input('caller'),
        ]);
    }

    /**
     * One event about the room of a machine.
     */
    public function room(): MachineRoomReportData
    {
        return MachineRoomReportData::validateAndCreate([
            'number' => $this->input('event.number'),
            'places' => $this->input('event.places'),
            'docker' => $this->input('event.docker'),
            'freeMemoryBytes' => $this->input('event.free_memory_bytes', 0),
            'freeDiskBytes' => $this->input('event.free_disk_bytes', 0),
            'at' => $this->input('event.at'),
            'heardAt' => $this->input('heard_at'),
        ]);
    }
}
