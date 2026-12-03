import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
const GiveProjectToAgentController = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: GiveProjectToAgentController.url(args, options),
    method: 'post',
})

GiveProjectToAgentController.definition = {
    methods: ["post"],
    url: '/connections/projects/{project}/agents/{agent}/choose',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
GiveProjectToAgentController.url = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions) => {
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

    return GiveProjectToAgentController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
GiveProjectToAgentController.post = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: GiveProjectToAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
const GiveProjectToAgentControllerForm = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: GiveProjectToAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
GiveProjectToAgentControllerForm.post = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: GiveProjectToAgentController.url(args, options),
    method: 'post',
})

GiveProjectToAgentController.form = GiveProjectToAgentControllerForm

export default GiveProjectToAgentController