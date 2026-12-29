import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/line-tokens/secret/{secret}'
*/
const OpenSecretController = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenSecretController.url(args, options),
    method: 'post',
})

OpenSecretController.definition = {
    methods: ["post"],
    url: '/line-tokens/secret/{secret}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/line-tokens/secret/{secret}'
*/
OpenSecretController.url = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { secret: args }
    }

    if (Array.isArray(args)) {
        args = {
            secret: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        secret: args.secret,
    }

    return OpenSecretController.definition.url
            .replace('{secret}', parsedArgs.secret.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/line-tokens/secret/{secret}'
*/
OpenSecretController.post = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenSecretController.url(args, options),
    method: 'post',
})

export default OpenSecretController