import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
export const bundle = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundle.url(options),
    method: 'get',
})

bundle.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
bundle.url = (options?: RouteQueryOptions) => {
    return bundle.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
bundle.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundle.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
bundle.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: bundle.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
const bundleForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundle.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
bundleForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundle.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
bundleForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundle.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

bundle.form = bundleForm

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
export const bundleContent = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundleContent.url(args, options),
    method: 'get',
})

bundleContent.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle/{digest}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
bundleContent.url = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { digest: args }
    }

    if (Array.isArray(args)) {
        args = {
            digest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        digest: args.digest,
    }

    return bundleContent.definition.url
            .replace('{digest}', parsedArgs.digest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
bundleContent.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundleContent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
bundleContent.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: bundleContent.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
const bundleContentForm = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundleContent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
bundleContentForm.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundleContent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
bundleContentForm.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundleContent.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

bundleContent.form = bundleContentForm

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:20
* @route '/terminal/sessions'
*/
export const sessions = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sessions.url(options),
    method: 'post',
})

sessions.definition = {
    methods: ["post"],
    url: '/terminal/sessions',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:20
* @route '/terminal/sessions'
*/
sessions.url = (options?: RouteQueryOptions) => {
    return sessions.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:20
* @route '/terminal/sessions'
*/
sessions.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sessions.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:20
* @route '/terminal/sessions'
*/
const sessionsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sessions.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Terminal\RegisterTerminalSessionController::__invoke
* @see app/Http/Controllers/Terminal/RegisterTerminalSessionController.php:20
* @route '/terminal/sessions'
*/
sessionsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sessions.url(options),
    method: 'post',
})

sessions.form = sessionsForm

const terminal = {
    bundle: Object.assign(bundle, bundle),
    bundleContent: Object.assign(bundleContent, bundleContent),
    sessions: Object.assign(sessions, sessions),
}

export default terminal