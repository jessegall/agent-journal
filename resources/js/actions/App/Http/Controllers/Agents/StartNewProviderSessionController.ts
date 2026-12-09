import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
const StartNewProviderSessionController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartNewProviderSessionController.url(args, options),
    method: 'post',
})

StartNewProviderSessionController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/provider-session/new',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
StartNewProviderSessionController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StartNewProviderSessionController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
StartNewProviderSessionController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartNewProviderSessionController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
const StartNewProviderSessionControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartNewProviderSessionController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
StartNewProviderSessionControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartNewProviderSessionController.url(args, options),
    method: 'post',
})

StartNewProviderSessionController.form = StartNewProviderSessionControllerForm

export default StartNewProviderSessionController