import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\ChooseNextStartController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextStartController.php:17
* @route '/agents/{agent}/next-start'
*/
const ChooseNextStartController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseNextStartController.url(args, options),
    method: 'post',
})

ChooseNextStartController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/next-start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ChooseNextStartController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextStartController.php:17
* @route '/agents/{agent}/next-start'
*/
ChooseNextStartController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChooseNextStartController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ChooseNextStartController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextStartController.php:17
* @route '/agents/{agent}/next-start'
*/
ChooseNextStartController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseNextStartController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChooseNextStartController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextStartController.php:17
* @route '/agents/{agent}/next-start'
*/
const ChooseNextStartControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseNextStartController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChooseNextStartController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextStartController.php:17
* @route '/agents/{agent}/next-start'
*/
ChooseNextStartControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseNextStartController.url(args, options),
    method: 'post',
})

ChooseNextStartController.form = ChooseNextStartControllerForm

export default ChooseNextStartController