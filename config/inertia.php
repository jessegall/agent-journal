<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Server Side Rendering
    |--------------------------------------------------------------------------
    |
    | These options configures if and how Inertia uses Server Side Rendering
    | to pre-render each initial request made to your application's pages
    | so that server rendered HTML is delivered for the user's browser.
    |
    | See: https://inertiajs.com/server-side-rendering
    |
    */

    'ssr' => [
        'enabled' => false,
        'url' => 'http://127.0.0.1:13714',
        // 'bundle' => base_path('bootstrap/ssr/ssr.mjs'),

    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | These options configure how Inertia discovers page components on the
    | filesystem. The paths and extensions are used to locate components
    | when rendering responses and during testing assertions.
    |
    */

    'pages' => [
        'paths' => [resource_path('js/pages')],
        'extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Testing
    |--------------------------------------------------------------------------
    |
    | The values described here are used to locate Inertia components on the
    | filesystem. For instance, when using `assertInertia`, the assertion
    | attempts to locate the component as a file relative to the paths.
    |
    */

    'testing' => ['ensure_pages_exist' => true],

    /*
    |--------------------------------------------------------------------------
    | Dev tools
    |--------------------------------------------------------------------------
    |
    | The development tool records each request under storage/inertia-devtools.
    | Every value under these keys is redacted before it is stored, so a token,
    | key or sign-in code typed into a page never lands in a recording.
    |
    */

    'devtools' => [
        'redact' => [
            'keys' => ['code', 'token', 'secret', 'password', 'password_confirmation', 'key', 'apiKey', 'journalToken'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | History
    |--------------------------------------------------------------------------
    |
    | The browser keeps what a page showed encrypted, so nobody reads it there
    | once its user signed out and the key is gone.
    |
    */

    'history' => ['encrypt' => true],

];
