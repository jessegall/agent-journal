<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * How a request to a recipient carries the journal's credentials, which is part of what is approved.
 */
enum AuthMechanism: string
{
    // The browser goes there; the journal sends it no secret.
    case BrowserRedirect = 'browser-redirect';
    // The client id and secret go in the form body, as an authorization code exchange or a refresh sends them.
    case ClientSecretForm = 'client-secret-form';
    // The grant's access token goes as a bearer token.
    case BearerToken = 'bearer-token';
    // The client id and secret go as HTTP basic authentication, as GitHub's grant revocation asks.
    case ClientBasic = 'client-basic';
    // The access token goes as the Git password, with the module's Git user name.
    case GitPassword = 'git-password';
}
