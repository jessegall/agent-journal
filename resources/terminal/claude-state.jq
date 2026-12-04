def trusted:
    {hasTrustDialogAccepted: true, hasCompletedProjectOnboarding: true};

def saved_object:
    (try fromjson catch {}) | if type == "object" then . else {} end;

(($link | saved_object | .path) // $folder) as $linked
| ($account | saved_object | .oauthAccount) as $login
| {hasCompletedOnboarding: true, projects: {($folder): trusted}}
| if ($linked | type) == "string" and ($linked == $folder or ($folder | startswith($linked + "/"))) then
      .projects[$linked] = trusted
  else .
  end
| if ($login | type) == "object" then
      .oauthAccount = $login
  else .
  end
