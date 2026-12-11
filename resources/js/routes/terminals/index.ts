import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
export const bundleDigest = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundleDigest.url(options),
    method: 'get',
})

bundleDigest.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
bundleDigest.url = (options?: RouteQueryOptions) => {
    return bundleDigest.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
bundleDigest.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundleDigest.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
bundleDigest.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: bundleDigest.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
const bundleDigestForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundleDigest.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
bundleDigestForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundleDigest.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
bundleDigestForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundleDigest.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

bundleDigest.form = bundleDigestForm

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
export const bundle = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundle.url(args, options),
    method: 'get',
})

bundle.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle/{digest}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
bundle.url = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return bundle.definition.url
            .replace('{digest}', parsedArgs.digest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
bundle.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundle.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
bundle.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: bundle.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
const bundleForm = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundle.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
bundleForm.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundle.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
bundleForm.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: bundle.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

bundle.form = bundleForm

/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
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
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
sessions.url = (options?: RouteQueryOptions) => {
    return sessions.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
sessions.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sessions.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
const sessionsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sessions.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
sessionsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sessions.url(options),
    method: 'post',
})

sessions.form = sessionsForm

const terminals = {
    bundleDigest: Object.assign(bundleDigest, bundleDigest),
    bundle: Object.assign(bundle, bundle),
    sessions: Object.assign(sessions, sessions),
}

export default terminals