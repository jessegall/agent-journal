import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
const ChangeAgentModelController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeAgentModelController.url(args, options),
    method: 'post',
})

ChangeAgentModelController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/model',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
ChangeAgentModelController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChangeAgentModelController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
ChangeAgentModelController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeAgentModelController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
const ChangeAgentModelControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeAgentModelController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
ChangeAgentModelControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeAgentModelController.url(args, options),
    method: 'post',
})

ChangeAgentModelController.form = ChangeAgentModelControllerForm

export default ChangeAgentModelController