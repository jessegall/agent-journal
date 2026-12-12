import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
export const logout = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(options),
    method: 'post',
})

logout.definition = {
    methods: ["post"],
    url: '/logout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
logout.url = (options?: RouteQueryOptions) => {
    return logout.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
logout.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
const logoutForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
logoutForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logout.url(options),
    method: 'post',
})

logout.form = logoutForm

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
export const login = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

login.definition = {
    methods: ["get","head"],
    url: '/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
login.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
login.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: login.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
const loginForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
loginForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
loginForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

login.form = loginForm

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
export const settings = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

settings.definition = {
    methods: ["get","head"],
    url: '/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
settings.url = (options?: RouteQueryOptions) => {
    return settings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
settings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
settings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
const settingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
settingsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
settingsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

settings.form = settingsForm

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
export const setup = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: setup.url(options),
    method: 'get',
})

setup.definition = {
    methods: ["get","head"],
    url: '/setup',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
setup.url = (options?: RouteQueryOptions) => {
    return setup.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
setup.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: setup.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
setup.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: setup.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
const setupForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setup.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
setupForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setup.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
setupForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: setup.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

setup.form = setupForm

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see Http/Controllers/Hooks/HookController.php:42
* @route '/hooks/{provider}'
*/
export const hooks = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: hooks.url(args, options),
    method: 'post',
})

hooks.definition = {
    methods: ["post"],
    url: '/hooks/{provider}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see Http/Controllers/Hooks/HookController.php:42
* @route '/hooks/{provider}'
*/
hooks.url = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { provider: args }
    }

    if (Array.isArray(args)) {
        args = {
            provider: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        provider: args.provider,
    }

    return hooks.definition.url
            .replace('{provider}', parsedArgs.provider.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see Http/Controllers/Hooks/HookController.php:42
* @route '/hooks/{provider}'
*/
hooks.post = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: hooks.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see Http/Controllers/Hooks/HookController.php:42
* @route '/hooks/{provider}'
*/
const hooksForm = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: hooks.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see Http/Controllers/Hooks/HookController.php:42
* @route '/hooks/{provider}'
*/
hooksForm.post = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: hooks.url(args, options),
    method: 'post',
})

hooks.form = hooksForm

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
export const shellLines = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: shellLines.url(options),
    method: 'post',
})

shellLines.definition = {
    methods: ["post"],
    url: '/shell-lines',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
shellLines.url = (options?: RouteQueryOptions) => {
    return shellLines.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
shellLines.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: shellLines.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
const shellLinesForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: shellLines.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
shellLinesForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: shellLines.url(options),
    method: 'post',
})

shellLines.form = shellLinesForm

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
export const shellSegments = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: shellSegments.url(args, options),
    method: 'post',
})

shellSegments.definition = {
    methods: ["post"],
    url: '/shell-segments/{segment}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
shellSegments.url = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { segment: args }
    }

    if (Array.isArray(args)) {
        args = {
            segment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        segment: args.segment,
    }

    return shellSegments.definition.url
            .replace('{segment}', parsedArgs.segment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
shellSegments.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: shellSegments.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
const shellSegmentsForm = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: shellSegments.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
shellSegmentsForm.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: shellSegments.url(args, options),
    method: 'post',
})

shellSegments.form = shellSegmentsForm

/**
* @see \App\Http\Controllers\Hooks\FileChangesController::__invoke
* @see Http/Controllers/Hooks/FileChangesController.php:24
* @route '/file-changes'
*/
export const fileChanges = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: fileChanges.url(options),
    method: 'post',
})

fileChanges.definition = {
    methods: ["post"],
    url: '/file-changes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\FileChangesController::__invoke
* @see Http/Controllers/Hooks/FileChangesController.php:24
* @route '/file-changes'
*/
fileChanges.url = (options?: RouteQueryOptions) => {
    return fileChanges.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\FileChangesController::__invoke
* @see Http/Controllers/Hooks/FileChangesController.php:24
* @route '/file-changes'
*/
fileChanges.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: fileChanges.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\FileChangesController::__invoke
* @see Http/Controllers/Hooks/FileChangesController.php:24
* @route '/file-changes'
*/
const fileChangesForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: fileChanges.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\FileChangesController::__invoke
* @see Http/Controllers/Hooks/FileChangesController.php:24
* @route '/file-changes'
*/
fileChangesForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: fileChanges.url(options),
    method: 'post',
})

fileChanges.form = fileChangesForm

/**
* @see \App\Http\Controllers\HomeController::__invoke
* @see Http/Controllers/HomeController.php:25
* @route '/'
*/
export const home = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

home.definition = {
    methods: ["get","head"],
    url: '/',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\HomeController::__invoke
* @see Http/Controllers/HomeController.php:25
* @route '/'
*/
home.url = (options?: RouteQueryOptions) => {
    return home.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\HomeController::__invoke
* @see Http/Controllers/HomeController.php:25
* @route '/'
*/
home.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\HomeController::__invoke
* @see Http/Controllers/HomeController.php:25
* @route '/'
*/
home.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: home.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\HomeController::__invoke
* @see Http/Controllers/HomeController.php:25
* @route '/'
*/
const homeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\HomeController::__invoke
* @see Http/Controllers/HomeController.php:25
* @route '/'
*/
homeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\HomeController::__invoke
* @see Http/Controllers/HomeController.php:25
* @route '/'
*/
homeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

home.form = homeForm
