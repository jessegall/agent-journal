import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:38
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
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:38
* @route '/connections/projects'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see app/Http/Controllers/Connections/ProjectsController.php:38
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

const ProjectsController = { index }

export default ProjectsController