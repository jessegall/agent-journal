import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/terminal/client/files'
*/
const ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8.url(options),
    method: 'get',
})

ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8.definition = {
    methods: ["get","head"],
    url: '/terminal/client/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/terminal/client/files'
*/
ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8.url = (options?: RouteQueryOptions) => {
    return ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/terminal/client/files'
*/
ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/terminal/client/files'
*/
ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/hooks/journal/client-files'
*/
const ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7.url(options),
    method: 'get',
})

ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7.definition = {
    methods: ["get","head"],
    url: '/hooks/journal/client-files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/hooks/journal/client-files'
*/
ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7.url = (options?: RouteQueryOptions) => {
    return ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/hooks/journal/client-files'
*/
ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientFilesController::__invoke
* @route '/hooks/journal/client-files'
*/
ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7.url(options),
    method: 'head',
})

/**
* Multiple routes resolve to \Domain\Terminals\Http\Controllers\ShowClientFilesController::ShowClientFilesController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `ShowClientFilesController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const ShowClientFilesController = {
    '/terminal/client/files': ShowClientFilesControllera31eec0698e524c16d75d3bd17954ff8,
    '/hooks/journal/client-files': ShowClientFilesControllerded8ab5c88160971055dab1d5bf984e7,
}

export default ShowClientFilesController