#!/bin/sh
# Reports the folder it runs in, and its computer's name when that is not the journal's, to the journal at
# {!! $reportAddress !!}, once, with the script's one-time code; the owner then confirms it on the Projects page.
set -u
m=''
{!! $machineLine !!}
p=$(pwd -P && printf .) || exit 1
p=${p%.}
p=${p%?}
curl --silent --show-error --fail-with-body --max-time 20 --request POST --header "Accept: application/json" \
    --header "Authorization: Bearer {!! $code !!}" \
    --data-urlencode "path=$p" --data-urlencode "machine=$m" "{!! $reportAddress !!}"
