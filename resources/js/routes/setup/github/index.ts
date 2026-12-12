import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
export const command = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: command.url(options),
    method: 'get',
})

command.definition = {
    methods: ["get","head"],
    url: '/setup/github/command',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
command.url = (options?: RouteQueryOptions) => {
    return command.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
command.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: command.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
command.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: command.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
const commandForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: command.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
commandForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: command.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
commandForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: command.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

command.form = commandForm

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
export const token = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: token.url(options),
    method: 'get',
})

token.definition = {
    methods: ["get","head"],
    url: '/setup/github/token',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
token.url = (options?: RouteQueryOptions) => {
    return token.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
token.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: token.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
token.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: token.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
const tokenForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: token.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
tokenForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: token.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
tokenForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: token.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

token.form = tokenForm

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
export const repositories = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: repositories.url(options),
    method: 'get',
})

repositories.definition = {
    methods: ["get","head"],
    url: '/setup/github/repositories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
repositories.url = (options?: RouteQueryOptions) => {
    return repositories.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
repositories.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: repositories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
repositories.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: repositories.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
const repositoriesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: repositories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
repositoriesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: repositories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
repositoriesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: repositories.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

repositories.form = repositoriesForm

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
export const connecting = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connecting.url(options),
    method: 'get',
})

connecting.definition = {
    methods: ["get","head"],
    url: '/setup/github/connecting',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
connecting.url = (options?: RouteQueryOptions) => {
    return connecting.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
connecting.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connecting.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
connecting.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: connecting.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
const connectingForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: connecting.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
connectingForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: connecting.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
connectingForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: connecting.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

connecting.form = connectingForm
