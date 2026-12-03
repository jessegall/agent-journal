import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import projects46b84a from './projects'
import worktrees from './worktrees'
/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:38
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
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
projects.url = (options?: RouteQueryOptions) => {
    return projects.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
projects.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: projects.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
projects.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: projects.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
const projectsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: projects.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
projectsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: projects.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::projects
* @see app/Http/Controllers/Connections/ProjectsController.php:38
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

const connections = {
    projects: Object.assign(projects, projects46b84a),
    worktrees: Object.assign(worktrees, worktrees),
}

export default connections