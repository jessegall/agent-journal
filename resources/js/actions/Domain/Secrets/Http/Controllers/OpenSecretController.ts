import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/line-tokens/secret/{secret}'
*/
const OpenSecretController7bbe0ce41247e953d6cb2776bacbf57c = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenSecretController7bbe0ce41247e953d6cb2776bacbf57c.url(args, options),
    method: 'post',
})

OpenSecretController7bbe0ce41247e953d6cb2776bacbf57c.definition = {
    methods: ["post"],
    url: '/line-tokens/secret/{secret}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/line-tokens/secret/{secret}'
*/
OpenSecretController7bbe0ce41247e953d6cb2776bacbf57c.url = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenSecretController7bbe0ce41247e953d6cb2776bacbf57c.definition.url
            .replace('{secret}', parsedArgs.secret.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/line-tokens/secret/{secret}'
*/
OpenSecretController7bbe0ce41247e953d6cb2776bacbf57c.post = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenSecretController7bbe0ce41247e953d6cb2776bacbf57c.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/secret-values/{secret}'
*/
const OpenSecretController17c5f8616515efed4b7dbbf312a3ee4e = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenSecretController17c5f8616515efed4b7dbbf312a3ee4e.url(args, options),
    method: 'post',
})

OpenSecretController17c5f8616515efed4b7dbbf312a3ee4e.definition = {
    methods: ["post"],
    url: '/secret-values/{secret}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/secret-values/{secret}'
*/
OpenSecretController17c5f8616515efed4b7dbbf312a3ee4e.url = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenSecretController17c5f8616515efed4b7dbbf312a3ee4e.definition.url
            .replace('{secret}', parsedArgs.secret.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::__invoke
* @route '/secret-values/{secret}'
*/
OpenSecretController17c5f8616515efed4b7dbbf312a3ee4e.post = (args: { secret: string | number } | [secret: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenSecretController17c5f8616515efed4b7dbbf312a3ee4e.url(args, options),
    method: 'post',
})

/**
* Multiple routes resolve to \Domain\Secrets\Http\Controllers\OpenSecretController::OpenSecretController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `OpenSecretController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const OpenSecretController = {
    '/line-tokens/secret/{secret}': OpenSecretController7bbe0ce41247e953d6cb2776bacbf57c,
    '/secret-values/{secret}': OpenSecretController17c5f8616515efed4b7dbbf312a3ee4e,
}

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::ofNamedToken
* @route '/secret-values/{kind}:{secret}'
*/
export const ofNamedToken = (args: { kind: string | number, secret: string | number } | [kind: string | number, secret: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ofNamedToken.url(args, options),
    method: 'post',
})

ofNamedToken.definition = {
    methods: ["post"],
    url: '/secret-values/{kind}:{secret}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::ofNamedToken
* @route '/secret-values/{kind}:{secret}'
*/
ofNamedToken.url = (args: { kind: string | number, secret: string | number } | [kind: string | number, secret: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            kind: args[0],
            secret: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        kind: args.kind,
        secret: args.secret,
    }

    return ofNamedToken.definition.url
            .replace('{kind}', parsedArgs.kind.toString())
            .replace('{secret}', parsedArgs.secret.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Secrets\Http\Controllers\OpenSecretController::ofNamedToken
* @route '/secret-values/{kind}:{secret}'
*/
ofNamedToken.post = (args: { kind: string | number, secret: string | number } | [kind: string | number, secret: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ofNamedToken.url(args, options),
    method: 'post',
})

OpenSecretController.ofNamedToken = ofNamedToken

export default OpenSecretController