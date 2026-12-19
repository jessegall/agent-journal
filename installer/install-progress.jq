# The values a progress screen starts with: every step it shows waiting, and the first one in hand since now.
# Input: the screen. Argument: $now, the time in seconds.

(.sections[] | select(.type == "steps") | .steps) as $steps
| ($steps | map({(.state | ltrimstr("{state.") | rtrimstr("}")): "Waiting"}) | add)
  + {current_step: $steps[0].label, current_done: 0, current_total: null, current_started: $now}
