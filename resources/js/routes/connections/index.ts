import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import projects46b84a from './projects'
import worktrees from './worktrees'
/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
export const projects = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: projects.url(options),
    method: 'get',
})

projects.definition = {
    methods: ["get","head"],
    url: '/connections/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
projects.url = (options?: RouteQueryOptions) => {
    return projects.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
projects.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: projects.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
projects.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: projects.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
const projectsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: projects.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
projectsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: projects.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:18
* @route '/connections/projects'
*/
projectsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: projects.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

projects.form = projectsForm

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

const connections = {
    projects: Object.assign(projects, projects46b84a),
    project: Object.assign(project, project),
    worktrees: Object.assign(worktrees, worktrees),
}

export default connections