# Each tab-separated sample gives the container ID, service, role, limit, current usage, and peak usage.
include "service-memory-budget";

def samples($data):
    [$data | split("\n")[] | select(length > 0) | split("\t") | {
        id: .[0],
        service: .[1],
        role: .[2],
        limitBytes: (.[3] | tonumber),
        currentBytes: (.[4] | tonumber? // null),
        peakBytes: (.[5] | tonumber? // null)
    }];

def exceeds($used; $limit; $percent):
    $used != null and $limit > 0 and ($used * 100 > $limit * $percent);

INDEX(samples($idle)[]; .id) as $initial
| samples($peak) as $final
| INDEX($final[]; .id) as $present
| $final
| map(. + {
    idleBytes: $initial[.id].currentBytes,
    idleOverLimit: exceeds($initial[.id].currentBytes; .limitBytes; idle_percent),
    peakOverLimit: exceeds(.peakBytes; .limitBytes; peak_percent)
})
| {
    services: .,
    overLimit: map(select(.idleOverLimit or .peakOverLimit)),
    missing: (
        map(select(.limitBytes > 0 and (.idleBytes == null or .peakBytes == null)) | .service)
        + [$initial[] | select($present[.id] == null) | .service]
        | unique
    )
}
