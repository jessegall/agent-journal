import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::advertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:34
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
export const advertisement = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: advertisement.url(args, options),
    method: 'get',
})

advertisement.definition = {
    methods: ["get","head"],
    url: '/integrations/github/clones/{import}/repository.git/info/refs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::advertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:34
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
advertisement.url = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { import: args }
    }

    if (Array.isArray(args)) {
        args = {
            import: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        import: args.import,
    }

    return advertisement.definition.url
            .replace('{import}', parsedArgs.import.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::advertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:34
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
advertisement.get = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: advertisement.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::advertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:34
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
advertisement.head = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: advertisement.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::advertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:34
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
const advertisementForm = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: advertisement.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::advertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:34
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
advertisementForm.get = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: advertisement.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::advertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:34
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
advertisementForm.head = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: advertisement.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

advertisement.form = advertisementForm

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::pack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:43
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
export const pack = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: pack.url(args, options),
    method: 'post',
})

pack.definition = {
    methods: ["post"],
    url: '/integrations/github/clones/{import}/repository.git/git-upload-pack',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::pack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:43
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
pack.url = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { import: args }
    }

    if (Array.isArray(args)) {
        args = {
            import: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        import: args.import,
    }

    return pack.definition.url
            .replace('{import}', parsedArgs.import.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::pack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:43
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
pack.post = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: pack.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::pack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:43
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
const packForm = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: pack.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::pack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:43
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
packForm.post = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: pack.url(args, options),
    method: 'post',
})

pack.form = packForm

const GithubCloneRelayController = { advertisement, pack }

export default GithubCloneRelayController