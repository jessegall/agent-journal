# How far the downloads and the build are, in hundredths, from what Docker printed: the images downloaded of those it
# began to download fill the first fifth, and the build steps Docker finished fill the rest, out of the steps the
# Dockerfiles plan ($planned) or the stages Docker began count, whichever is more. It stays below 100 while running: the
# install says 100 once the build has ended.

[split("\n")[] | sub("^ +"; "")] as $lines
| ([$lines[] | capture("^Image (?<name>[^ ]+) Pulling") | .name] | unique | length) as $pulls
| ([$lines[] | capture("^Image (?<name>[^ ]+) Pulled") | .name] | unique | length) as $pulled
| [$lines[] | capture("^#(?<id>[0-9]+) \\[(?<stage>[^]]*[^0-9 ]) *[0-9]+/(?<steps>[0-9]+)\\]")] as $started
| ([$lines[] | capture("^#(?<id>[0-9]+) (DONE|CACHED)") | .id] | unique) as $finished
| ([([$started[] | {key: .stage, value: (.steps | tonumber)}] | from_entries | [.[]] | add // 0), $planned] | max) as $steps
| ([$started[] | .id] | unique | map(select(. as $id | $finished | index($id))) | length) as $built
| ((if $pulls > 0 then 20 * $pulled / $pulls else 0 end)
    + (if $steps > 0 then 80 * ([$built, $steps] | min) / $steps else 0 end))
| [floor, 99] | min
