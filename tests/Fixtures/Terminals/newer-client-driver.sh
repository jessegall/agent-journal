#!/bin/sh
# A driver that names a newer client to the display around it, as the waiter does, and ends with 7 once the display runs
# the lines of that client and typed a line with them.
set -u

# Prints the process that started the driver, which is the display around it.
display_of_driver() {
    sed 's/.*) //' "/proc/$(cat "$folder/driver")/stat" | cut -d ' ' -f 2
}

folder=$JOURNAL_DISPLAY_FOLDER
newer="$folder/newer"
mkdir -p "$newer"
cp -R "$(cat "$folder/client")/lib" "$newer/lib"
newer=$(cd "$newer" && pwd)
display=$(display_of_driver)
printf '%s\n' "$newer" > "$folder/newer-client.next"
mv "$folder/newer-client.next" "$folder/newer-client"
until [ "$(cat "$folder/client")" = "$newer" ]; do sleep 0.1; done
printf 'goes on\n'
[ "$display" != "$(display_of_driver)" ] || printf 'the same display\n'
printf 'work waits' > "$folder/wake-line.next"
mv "$folder/wake-line.next" "$folder/wake-line"
# A terminal without input gives an end first: it reads on.
until read -r line; do :; done
printf 'typed %s\n' "$line"
exit 7
