# Reads what Compose describes and what docker inspect says of the running containers, in that order, and writes one line
# for each thing missing: remake <service>, or connect|reconnect <service> <container> <network> <address> <aliases>.
.[0] as $config
| .[1][]
| select(.State.Running)
| .Config.Labels["com.docker.compose.service"] as $service
| $config.services[$service // ""] as $wanted
| select($wanted != null)
| (.Name | ltrimstr("/")) as $name
| (.NetworkSettings.Networks // {}) as $joined
| [.Mounts[]?.Destination] as $mounts
| if any($wanted.volumes[]?; .type != "tmpfs" and (.target as $target | $mounts | index([$target]) == null)) then
    "remake \($service)"
else empty end,
(
    select($wanted.network_mode == null)
    | ($wanted.networks // {}) | to_entries[]
    | $config.networks[.key].name as $network
    | ([$service] + (.value.aliases // []) | unique) as $aliases
    | $joined[$network] as $there
    | (if $there == null then "connect"
        elif ($aliases - (($there.Aliases // []) + ($there.DNSNames // []))) != [] then "reconnect"
        else empty end) as $action
    | "\($action) \($service) \($name) \($network) \(.value.ipv4_address // "-") \($aliases | join(" "))"
)
