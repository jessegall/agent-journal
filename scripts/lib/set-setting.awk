# Rewrites .env with the setting named in SETTING_NAME set to SETTING_VALUE, both read from the environment so the
# value never shows in a process's arguments.
BEGIN { name = ENVIRON["SETTING_NAME"]; value = ENVIRON["SETTING_VALUE"] }
index($0, name "=") == 1 { print name "=" value; next }
{ print }
