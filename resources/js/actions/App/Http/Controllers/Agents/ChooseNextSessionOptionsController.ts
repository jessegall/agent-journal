import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
const ChooseNextSessionOptionsController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseNextSessionOptionsController.url(args, options),
    method: 'post',
})

ChooseNextSessionOptionsController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/next-start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
ChooseNextSessionOptionsController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChooseNextSessionOptionsController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
ChooseNextSessionOptionsController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseNextSessionOptionsController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
const ChooseNextSessionOptionsControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseNextSessionOptionsController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
ChooseNextSessionOptionsControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseNextSessionOptionsController.url(args, options),
    method: 'post',
})

ChooseNextSessionOptionsController.form = ChooseNextSessionOptionsControllerForm

export default ChooseNextSessionOptionsController