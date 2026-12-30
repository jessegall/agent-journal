# The chart's values of a cluster install: the release, its name, its images under the registry named, the domain its
# Ingress serves or the node port users reach it on, the cluster's DNS and the private ranges agents may never reach,
# what its containers ask the cluster to set aside, the most the agents may use, the priority of its pods where the
# installer may make one, and the AppArmor profile of every pod when one is given.

include "service-memory-budget";

# From here on a node has room for what the journal would like to be set aside; below it the small amounts of the chart
# hold, as a pod that asks for more than there is never starts.
def is_roomy: $room.cpu >= 8000 and $room.memory >= 16 * 1073741824;

# What agents may use together when nobody chose it: a part of the only node, so they never push the journal off it.
def agents_memory: if $memory != "" then $memory
  elif $room.nodes == 1 then "\($room.total * 0.6 / 1048576 | floor)Mi"
  else "" end;

def agents_limits: (if $cpu == "" then {} else {cpu: $cpu} end)
  + (if agents_memory == "" then {} else {memory: agents_memory} end);

# A share of the room on the node, within what a single service needs.
def service_memory($divisor; $minimum; $maximum):
  [[$room.memory / 1048576 / $divisor | floor, $minimum] | max, $maximum] | min;

# What each of the smaller parts sets aside, also where no share of the room is given.
def small_requests:
  {worker: "128Mi", scheduler: "128Mi", long: "128Mi", agents: "256Mi", credentials: "64Mi", fileEdits: "32Mi",
   connections: "32Mi", viewer: "32Mi", viewerDoor: "16Mi"}
  | map_values({requests: {memory: .}});

# What all pods set aside together in mebibytes while an update runs: its app, web server, hooks and live connection stand
# beside those of the release before it.
def set_aside:
  map_values(.requests.memory // "0Mi" | mebibytes)
  | . as $each
  | [3 * .app, 2 * (.web + .signals + .hooks + .reverb), .postgres, .redis, .fileEdits, .connections, .viewer, 3 * .viewerDoor, .agents, .credentials, .scheduler,
     2 * .coreWorker, .turns, .background,
     ($workers[] | split("-")[0] | if . == "long" then $each.long else $each.worker end)]
  | add;

# The same resources, each with less set aside by the same part when together they do not fit on the node: a pod that asks
# for more than there is never starts. A tenth stays free for what others start there.
def fitted:
  (if $room.memory > 0 then $room.memory / 1048576 * 0.9 / set_aside else 1 end) as $part
  | if $part >= 1 then . else map_values(.requests.memory |= "\(mebibytes * $part | floor)Mi") end;

def service_resources($background):
  service_memory(64; 32; 256) as $smallMiB
  | service_memory(16; 128; 1024) as $mediumMiB
  | service_memory(8; 256; 2048) as $largeMiB
  | php_service_budgets($largeMiB; $mediumMiB) as $workers
  | "\($smallMiB)Mi" as $small
  | "\($mediumMiB)Mi" as $medium
  | "\($largeMiB)Mi" as $large
  | {app: {requests: {memory: $large}},
     web: {requests: {memory: $small}}, hooks: {requests: {memory: $small}}, signals: {requests: {memory: $small}},
     reverb: {requests: {memory: $small}}, postgres: {requests: {memory: $large}}, redis: {requests: {memory: $medium}},
     coreWorker: {requests: {memory: $medium}}, turns: {requests: {memory: $large}},
     worker: {limits: {memory: "\($workers.worker)Mi"}},
     credentials: {limits: {memory: "\($workers.credentials)Mi"}},
     scheduler: {limits: {memory: "\($workers.scheduler)Mi"}},
     long: {limits: {memory: "\($workers.long)Mi"}},
     background: {requests: {memory: $medium}, limits: {memory: "\($background.limitMiB)Mi"}}};

(if $room.cpu > 0 and $room.memory > 0 then hook_budget($room.cpu / 1000) else hook_budget(8) end) as $background
| {
  commit: $commit,
  release: $app_tag,
  hostUpdater: ($registry == "docker.io/journal"),
  viewerBuild: $viewer_build,
  hookWorkers: $background.workers,
  name: $name,
  address: $address,
  pullPolicy: (if $registry == "docker.io/journal" then "Never" else "IfNotPresent" end),
  images: {
    app: "\($registry)/app:\($app_tag)",
    credentials: "\($registry)/credentials:\($commit)",
    web: "\($registry)/web:\($commit)",
    hooks: "\($registry)/hooks:\($commit)",
    tunnel: "\($registry)/tunnel:\($commit)",
    viewer: "\($registry)/artifact-viewer:\($commit)"
  },
  ingress: (if $domain == "" then {} else {host: $domain} + $certificate end),
  webNodePort: (if $domain == "" then ($port | tonumber) else "" end),
  network: {
    dnsAddress: $dns,
    blockedRanges: ["10.0.0.0/8", "172.16.0.0/12", "192.168.0.0/16", "100.64.0.0/10", "169.254.0.0/16"]
  }
}
+ {resources: (small_requests * (if is_roomy then $amounts else {} end)
  * (if $room.memory > 0 then service_resources($background) else {} end)
  * {agents: ({requests: {cpu: "100m", memory: "256Mi"}} + (if agents_limits == {} then {} else {limits: agents_limits} end))}
  | if $room.memory > 0 then fitted else . end)}
+ (if $priority == "" then {} else {priorityClass: $priority} end)
+ (if $apparmor == "" then {} else {appArmor: $apparmor} end)
