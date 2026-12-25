import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/terminal/client/files'
*/
export const files = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: files.url(options),
    method: 'get',
})

files.definition = {
    methods: ["get","head"],
    url: '/terminal/client/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/terminal/client/files'
*/
files.url = (options?: RouteQueryOptions) => {
    return files.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/terminal/client/files'
*/
files.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: files.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/terminal/client/files'
*/
files.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: files.url(options),
    method: 'head',
})

const client = {
    files: Object.assign(files, files),
}

export default client