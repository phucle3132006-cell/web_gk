#!/bin/sh
php -S 0.0.0.0:8000 -t public &
web_pid=$!
printf '%s\n' "$web_pid" > var/web.pid
trap 'kill -TERM "$web_pid" 2>/dev/null; wait "$web_pid"; exit 0' TERM INT
wait "$web_pid"
status=$?
printf 'PHP web process exited with status %s\n' "$status" >&2
exit "$status"
