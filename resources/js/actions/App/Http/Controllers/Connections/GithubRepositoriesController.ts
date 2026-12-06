import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
const GithubRepositoriesController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: GithubRepositoriesController.url(options),
    method: 'get',
})

GithubRepositoriesController.definition = {
    methods: ["get","head"],
    url: '/connections/projects/github-repositories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
GithubRepositoriesController.url = (options?: RouteQueryOptions) => {
    return GithubRepositoriesController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
GithubRepositoriesController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: GithubRepositoriesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
GithubRepositoriesController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: GithubRepositoriesController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
const GithubRepositoriesControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: GithubRepositoriesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
GithubRepositoriesControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: GithubRepositoriesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
GithubRepositoriesControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: GithubRepositoriesController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

GithubRepositoriesController.form = GithubRepositoriesControllerForm

export default GithubRepositoriesController