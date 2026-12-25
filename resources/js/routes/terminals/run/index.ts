import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/hooks/journal/client-files'
*/
export const clientFiles = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: clientFiles.url(options),
    method: 'get',
})

clientFiles.definition = {
    methods: ["get","head"],
    url: '/hooks/journal/client-files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/hooks/journal/client-files'
*/
clientFiles.url = (options?: RouteQueryOptions) => {
    return clientFiles.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/hooks/journal/client-files'
*/
clientFiles.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: clientFiles.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/hooks/journal/client-files'
*/
clientFiles.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: clientFiles.url(options),
    method: 'head',
})

const run = {
    clientFiles: Object.assign(clientFiles, clientFiles),
}

export default run