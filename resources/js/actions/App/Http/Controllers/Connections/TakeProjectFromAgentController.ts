import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
const TakeProjectFromAgentController = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeProjectFromAgentController.url(args, options),
    method: 'post',
})

TakeProjectFromAgentController.definition = {
    methods: ["post"],
    url: '/connections/projects/{project}/agents/{agent}/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
TakeProjectFromAgentController.url = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            project: args[0],
            agent: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
        agent: args.agent,
    }

    return TakeProjectFromAgentController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
TakeProjectFromAgentController.post = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeProjectFromAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
const TakeProjectFromAgentControllerForm = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TakeProjectFromAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
TakeProjectFromAgentControllerForm.post = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TakeProjectFromAgentController.url(args, options),
    method: 'post',
})

TakeProjectFromAgentController.form = TakeProjectFromAgentControllerForm

export default TakeProjectFromAgentController