import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\ShowExtensionScreenshotController::__invoke
* @route '/settings/extensions/versions/{version}/screenshots/{screenshot}'
*/
const ShowExtensionScreenshotController = (args: { version: string | number, screenshot: string | number } | [version: string | number, screenshot: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowExtensionScreenshotController.url(args, options),
    method: 'get',
})

ShowExtensionScreenshotController.definition = {
    methods: ["get","head"],
    url: '/settings/extensions/versions/{version}/screenshots/{screenshot}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\ShowExtensionScreenshotController::__invoke
* @route '/settings/extensions/versions/{version}/screenshots/{screenshot}'
*/
ShowExtensionScreenshotController.url = (args: { version: string | number, screenshot: string | number } | [version: string | number, screenshot: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            version: args[0],
            screenshot: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        version: args.version,
        screenshot: args.screenshot,
    }

    return ShowExtensionScreenshotController.definition.url
            .replace('{version}', parsedArgs.version.toString())
            .replace('{screenshot}', parsedArgs.screenshot.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\ShowExtensionScreenshotController::__invoke
* @route '/settings/extensions/versions/{version}/screenshots/{screenshot}'
*/
ShowExtensionScreenshotController.get = (args: { version: string | number, screenshot: string | number } | [version: string | number, screenshot: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowExtensionScreenshotController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\ShowExtensionScreenshotController::__invoke
* @route '/settings/extensions/versions/{version}/screenshots/{screenshot}'
*/
ShowExtensionScreenshotController.head = (args: { version: string | number, screenshot: string | number } | [version: string | number, screenshot: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowExtensionScreenshotController.url(args, options),
    method: 'head',
})

export default ShowExtensionScreenshotController