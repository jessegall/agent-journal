import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\StopExtensionLookupController::__invoke
* @route '/settings/extensions/stop-look'
*/
export const stopLook = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stopLook.url(options),
    method: 'post',
})

stopLook.definition = {
    methods: ["post"],
    url: '/settings/extensions/stop-look',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\StopExtensionLookupController::__invoke
* @route '/settings/extensions/stop-look'
*/
stopLook.url = (options?: RouteQueryOptions) => {
    return stopLook.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\StopExtensionLookupController::__invoke
* @route '/settings/extensions/stop-look'
*/
stopLook.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stopLook.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\ShowExtensionScreenshotController::__invoke
* @route '/settings/extensions/versions/{version}/screenshots/{screenshot}'
*/
export const screenshot = (args: { version: string | number, screenshot: string | number } | [version: string | number, screenshot: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: screenshot.url(args, options),
    method: 'get',
})

screenshot.definition = {
    methods: ["get","head"],
    url: '/settings/extensions/versions/{version}/screenshots/{screenshot}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\ShowExtensionScreenshotController::__invoke
* @route '/settings/extensions/versions/{version}/screenshots/{screenshot}'
*/
screenshot.url = (args: { version: string | number, screenshot: string | number } | [version: string | number, screenshot: string | number ], options?: RouteQueryOptions) => {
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

    return screenshot.definition.url
            .replace('{version}', parsedArgs.version.toString())
            .replace('{screenshot}', parsedArgs.screenshot.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\ShowExtensionScreenshotController::__invoke
* @route '/settings/extensions/versions/{version}/screenshots/{screenshot}'
*/
screenshot.get = (args: { version: string | number, screenshot: string | number } | [version: string | number, screenshot: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: screenshot.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\ShowExtensionScreenshotController::__invoke
* @route '/settings/extensions/versions/{version}/screenshots/{screenshot}'
*/
screenshot.head = (args: { version: string | number, screenshot: string | number } | [version: string | number, screenshot: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: screenshot.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\RequestExtensionInstallController::__invoke
* @route '/settings/extensions/versions/{version}/install'
*/
export const install = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: install.url(args, options),
    method: 'post',
})

install.definition = {
    methods: ["post"],
    url: '/settings/extensions/versions/{version}/install',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestExtensionInstallController::__invoke
* @route '/settings/extensions/versions/{version}/install'
*/
install.url = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { version: args }
    }

    if (Array.isArray(args)) {
        args = {
            version: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        version: args.version,
    }

    return install.definition.url
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestExtensionInstallController::__invoke
* @route '/settings/extensions/versions/{version}/install'
*/
install.post = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: install.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\RequestExtensionUninstallController::__invoke
* @route '/settings/extensions/{extension}/uninstall'
*/
export const uninstall = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: uninstall.url(args, options),
    method: 'post',
})

uninstall.definition = {
    methods: ["post"],
    url: '/settings/extensions/{extension}/uninstall',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestExtensionUninstallController::__invoke
* @route '/settings/extensions/{extension}/uninstall'
*/
uninstall.url = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { extension: args }
    }

    if (Array.isArray(args)) {
        args = {
            extension: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        extension: args.extension,
    }

    return uninstall.definition.url
            .replace('{extension}', parsedArgs.extension.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestExtensionUninstallController::__invoke
* @route '/settings/extensions/{extension}/uninstall'
*/
uninstall.post = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: uninstall.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\RequestExtensionDataDeletionController::__invoke
* @route '/settings/extensions/{extension}/delete-data'
*/
export const deleteData = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteData.url(args, options),
    method: 'post',
})

deleteData.definition = {
    methods: ["post"],
    url: '/settings/extensions/{extension}/delete-data',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestExtensionDataDeletionController::__invoke
* @route '/settings/extensions/{extension}/delete-data'
*/
deleteData.url = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { extension: args }
    }

    if (Array.isArray(args)) {
        args = {
            extension: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        extension: args.extension,
    }

    return deleteData.definition.url
            .replace('{extension}', parsedArgs.extension.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestExtensionDataDeletionController::__invoke
* @route '/settings/extensions/{extension}/delete-data'
*/
deleteData.post = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteData.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions/versions/{version}'
*/
export const versions = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: versions.url(args, options),
    method: 'get',
})

versions.definition = {
    methods: ["get","head"],
    url: '/settings/extensions/versions/{version}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions/versions/{version}'
*/
versions.url = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { version: args }
    }

    if (Array.isArray(args)) {
        args = {
            version: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        version: args.version,
    }

    return versions.definition.url
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions/versions/{version}'
*/
versions.get = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: versions.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions/versions/{version}'
*/
versions.head = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: versions.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions/{extension}'
*/
export const show = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/extensions/{extension}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions/{extension}'
*/
show.url = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { extension: args }
    }

    if (Array.isArray(args)) {
        args = {
            extension: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        extension: args.extension,
    }

    return show.definition.url
            .replace('{extension}', parsedArgs.extension.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions/{extension}'
*/
show.get = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/extensions/{extension}'
*/
show.head = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const extensions = {
    versions: Object.assign(versions, versions),
    show: Object.assign(show, show),
}

export default extensions