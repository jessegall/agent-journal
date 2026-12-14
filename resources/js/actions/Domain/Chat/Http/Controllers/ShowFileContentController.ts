import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ShowFileContentController::__invoke
* @route '/files/{upload}/content'
*/
const ShowFileContentController = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowFileContentController.url(args, options),
    method: 'get',
})

ShowFileContentController.definition = {
    methods: ["get","head"],
    url: '/files/{upload}/content',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ShowFileContentController::__invoke
* @route '/files/{upload}/content'
*/
ShowFileContentController.url = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { upload: args }
    }

    if (Array.isArray(args)) {
        args = {
            upload: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        upload: args.upload,
    }

    return ShowFileContentController.definition.url
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ShowFileContentController::__invoke
* @route '/files/{upload}/content'
*/
ShowFileContentController.get = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowFileContentController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ShowFileContentController::__invoke
* @route '/files/{upload}/content'
*/
ShowFileContentController.head = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowFileContentController.url(args, options),
    method: 'head',
})

export default ShowFileContentController