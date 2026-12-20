import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Secrets\Http\Controllers\ReplaceSecretController::__invoke
* @route '/secrets/{secret}/replace'
*/
const ReplaceSecretController = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReplaceSecretController.url(args, options),
    method: 'post',
})

ReplaceSecretController.definition = {
    methods: ["post"],
    url: '/secrets/{secret}/replace',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Secrets\Http\Controllers\ReplaceSecretController::__invoke
* @route '/secrets/{secret}/replace'
*/
ReplaceSecretController.url = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ReplaceSecretController.definition.url
            .replace('{secret}', parsedArgs.secret.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Secrets\Http\Controllers\ReplaceSecretController::__invoke
* @route '/secrets/{secret}/replace'
*/
ReplaceSecretController.post = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReplaceSecretController.url(args, options),
    method: 'post',
})

export default ReplaceSecretController