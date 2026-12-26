# The chart's values of a cluster install: the release, its name, its images under the registry named, the domain its
# Ingress serves or the node port users reach it on, the cluster's DNS and the private ranges agents may never reach,
# the most the agents may use when a maximum is given, and the AppArmor profile of every pod when one is given.
{
  commit: $commit,
  name: $name,
  address: $address,
  images: {
    app: "\($registry)/app:\($commit)",
    credentials: "\($registry)/credentials:\($commit)",
    web: "\($registry)/web:\($commit)",
    hooks: "\($registry)/hooks:\($commit)"
  },
  ingress: (if $domain == "" then {} else {host: $domain} + $certificate end),
  webNodePort: (if $domain == "" then ($port | tonumber) else "" end),
  network: {
    dnsAddress: $dns,
    blockedRanges: ["10.0.0.0/8", "172.16.0.0/12", "192.168.0.0/16", "100.64.0.0/10", "169.254.0.0/16"]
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
