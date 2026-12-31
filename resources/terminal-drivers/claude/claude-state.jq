def trusted:
    {hasTrustDialogAccepted: true, hasCompletedProjectOnboarding: true};

def saved_object:
    (try fromjson catch {}) | if type == "object" then . else {} end;

($account | saved_object | .oauthAccount) as $login
| {hasCompletedOnboarding: true, resumeReturnDismissed: true, projects: {($project): trusted}}
| if ($login | type) == "object" then
      .oauthAccount = $login
  else .
  end
