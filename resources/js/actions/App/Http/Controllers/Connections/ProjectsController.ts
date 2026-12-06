import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/connections/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Connections\ProjectsController::project
* @see app/Http/Controllers/Connections/ProjectsController.php:23
* @route '/connections/projects/{project}'
*/
export const project = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: project.url(args, options),
    method: 'get',
})

project.definition = {
    methods: ["get","head"],
    url: '/connections/projects/{project}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\ProjectsController::project
* @see app/Http/Controllers/Connections/ProjectsController.php:23
* @route '/connections/projects/{project}'
*/
project.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { project: args }
    }

    if (Array.isArray(args)) {
        args = {
            project: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
    }

    return project.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ProjectsController::project
* @see app/Http/Controllers/Connections/ProjectsController.php:23
* @route '/connections/projects/{project}'
*/
project.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: project.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::project
* @see app/Http/Controllers/Connections/ProjectsController.php:23
* @route '/connections/projects/{project}'
*/
project.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: project.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::project
* @see app/Http/Controllers/Connections/ProjectsController.php:23
* @route '/connections/projects/{project}'
*/
const projectForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: project.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::project
* @see app/Http/Controllers/Connections/ProjectsController.php:23
* @route '/connections/projects/{project}'
*/
projectForm.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: project.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::project
* @see app/Http/Controllers/Connections/ProjectsController.php:23
* @route '/connections/projects/{project}'
*/
projectForm.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: project.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

project.form = projectForm

const ProjectsController = { index, project }

export default ProjectsController