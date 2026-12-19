# What a new chat starts with, as form values for curl's configuration: its program under the name command, whether it
# skips its permission questions, and what was chosen on each tab.
{command: .program, name, model, effort, account: (.account // ""), skip: (.skip // "")}
    + with_entries(select(.key | startswith("tab-")))
| to_entries[]
| "data-urlencode = " + ("\(.key)=\(.value)" | tojson)
