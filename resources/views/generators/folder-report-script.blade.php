#!/bin/sh
# Reports the folder it runs in to the journal at {!! $reportAddress !!}, once, with the one-time code this script
# was served for; the owner then confirms the folder on the Projects page.
set -u
{!! $machineGuard !!}
p=$(pwd -P && printf .) || exit 1
p=${p%.}
p=${p%?}
curl --silent --show-error --fail-with-body --max-time 20 --request POST --header "Accept: application/json" \
    --header "Authorization: Bearer {!! $code !!}" \
    --data-urlencode "path=$p" "{!! $reportAddress !!}"
