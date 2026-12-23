# The chart's values of a cluster install: the release, its name, its images under the registry named, the domain its
# Ingress serves or the node port users reach it on, the cluster's DNS and the private ranges agents may never reach,
# the addresses with a port agents may reach besides HTTPS, such as "203.0.113.7:22", the most the agents may use when a maximum is given, and the AppArmor profile of every pod when one is given.
{
  commit: $commit,
  name: $name,
  address: $address,
  images: {
    app: "\($registry)/app:\($commit)",
    credentials: "\($registry)/credentials:\($commit)",
    web: "\($registry)/web:\($commit)"
  },
  ingress: (if $domain == "" then {} else {host: $domain} + $certificate end),
  webNodePort: (if $domain == "" then ($port | tonumber) else "" end),
  network: {
    dnsAddress: $dns,
    blockedRanges: ["10.0.0.0/8", "172.16.0.0/12", "192.168.0.0/16", "100.64.0.0/10", "169.254.0.0/16"],
    openAddresses: ($open | [splits("[ ,]+") | select(. != "")] | map(
      capture("^(?<range>[0-9]{1,3}([.][0-9]{1,3}){3}(/[0-9]{1,2})?):(?<port>[0-9]{1,5})$")
      // error("JOURNAL_AGENTS_MAY_REACH takes addresses with a port, such as 203.0.113.7:22, not \(.)")
      | {range: (if (.range | contains("/")) then .range else "\(.range)/32" end), port: (.port | tonumber)}))
  }
}
+ (if $cpu == "" and $memory == "" then {} else {
  resources: {
    agents: {
      requests: {cpu: "100m", memory: "256Mi"},
      limits: ({} + (if $cpu == "" then {} else {cpu: $cpu} end) + (if $memory == "" then {} else {memory: $memory} end))
    }
  }
} end)
+ (if $apparmor == "" then {} else {appArmor: $apparmor} end)
