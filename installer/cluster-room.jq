# The room on the node with the most of it: what it has beside the pods of others, as millicores and bytes, all the memory
# it has, and how many nodes there are. Reads `kubectl get nodes,pods -A -o json`; the journal's own namespace counts as free.
def millicores: tostring | if endswith("m") then rtrimstr("m") | tonumber else tonumber * 1000 end;
def bytes:
  {"": 1, "k": 1e3, "M": 1e6, "G": 1e9, "T": 1e12, "Ki": 1024, "Mi": 1048576, "Gi": 1073741824, "Ti": 1099511627776, "m": 0.001} as $units
  | tostring | capture("^(?<amount>[0-9.]+)(?<unit>[A-Za-z]*)$") | (.amount | tonumber) * ($units[.unit] // 1);
def requested(amount): [(.spec.containers[], (.spec.initContainers // [] | .[] | select(.restartPolicy == "Always")))
  | .resources.requests // {} | amount] | add // 0;

[.items[] | select(.kind == "Pod" and .metadata.namespace != $namespace)
  | select(.status.phase != "Succeeded" and .status.phase != "Failed")
  | {node: (.spec.nodeName // ""), cpu: requested(.cpu // 0 | millicores), memory: requested(.memory // 0 | bytes)}] as $taken
| [.items[] | select(.kind == "Node" and (.spec.unschedulable // false | not)) | . as $node
  | [$taken[] | select(.node == $node.metadata.name)] as $here
  | (.status.allocatable.memory | bytes) as $memory
  | {cpu: ((.status.allocatable.cpu | millicores) - ([$here[].cpu] | add // 0)),
     memory: ($memory - ([$here[].memory] | add // 0)), total: $memory}] as $nodes
| ($nodes | max_by(.cpu)) // {cpu: 0, memory: 0, total: 0}
| . + {nodes: ($nodes | length)}
