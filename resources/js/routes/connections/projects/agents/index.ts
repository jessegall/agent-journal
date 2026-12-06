import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
export const choose = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(args, options),
    method: 'post',
})

choose.definition = {
    methods: ["post"],
    url: '/connections/projects/{project}/agents/{agent}/choose',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
choose.url = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions) => {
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

    return choose.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
choose.post = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
const chooseForm = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: choose.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\GiveProjectToAgentController::__invoke
* @see app/Http/Controllers/Connections/GiveProjectToAgentController.php:20
* @route '/connections/projects/{project}/agents/{agent}/choose'
*/
chooseForm.post = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: choose.url(args, options),
    method: 'post',
})

choose.form = chooseForm

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
export const leave = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(args, options),
    method: 'post',
})

leave.definition = {
    methods: ["post"],
    url: '/connections/projects/{project}/agents/{agent}/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
leave.url = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions) => {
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

    return leave.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
leave.post = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
const leaveForm = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: leave.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\TakeProjectFromAgentController::__invoke
* @see app/Http/Controllers/Connections/TakeProjectFromAgentController.php:16
* @route '/connections/projects/{project}/agents/{agent}/leave'
*/
leaveForm.post = (args: { project: string | number, agent: string | number } | [project: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: leave.url(args, options),
    method: 'post',
})

leave.form = leaveForm

const agents = {
    choose: Object.assign(choose, choose),
    leave: Object.assign(leave, leave),
}

export default agents