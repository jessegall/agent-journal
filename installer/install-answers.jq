# The answers of the installer's screens as name=value lines, each value as JSON: where the journal goes, where it
# runs, its name and whether it may read the home folder. Input: the saved place.

"folder=" + (.folder | tojson),
"address=" + (.address | tojson),
"place=" + ((.place // "machine") | tojson),
"name=" + (.name | tojson),
"bridge=" + ((.bridge // "off") | tojson)
