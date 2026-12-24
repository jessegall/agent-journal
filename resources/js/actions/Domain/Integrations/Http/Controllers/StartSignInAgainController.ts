import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\StartSignInAgainController::__invoke
* @route '/integrations/{integration}/sign-in-again'
*/
const StartSignInAgainController = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartSignInAgainController.url(args, options),
    method: 'post',
})

StartSignInAgainController.definition = {
    methods: ["post"],
    url: '/integrations/{integration}/sign-in-again',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StartSignInAgainController::__invoke
* @route '/integrations/{integration}/sign-in-again'
*/
StartSignInAgainController.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return StartSignInAgainController.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StartSignInAgainController::__invoke
* @route '/integrations/{integration}/sign-in-again'
*/
StartSignInAgainController.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartSignInAgainController.url(args, options),
    method: 'post',
})

export default StartSignInAgainController