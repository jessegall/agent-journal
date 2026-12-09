import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
const RetryProviderSessionController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetryProviderSessionController.url(args, options),
    method: 'post',
})

RetryProviderSessionController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/provider-session/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
RetryProviderSessionController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { agent: args }
    }

    if (Array.isArray(args)) {
        args = {
            agent: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
    }

    return RetryProviderSessionController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
RetryProviderSessionController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetryProviderSessionController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
const RetryProviderSessionControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RetryProviderSessionController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
RetryProviderSessionControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RetryProviderSessionController.url(args, options),
    method: 'post',
})

RetryProviderSessionController.form = RetryProviderSessionControllerForm

export default RetryProviderSessionController