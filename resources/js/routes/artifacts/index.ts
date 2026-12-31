import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import screens from './screens'
import play from './play'
import releases from './releases'
import links from './links'
import design_systems from './design_systems'
/**
* @see \Domain\Artifacts\Http\Controllers\DownloadArtifactController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/download'
*/
export const download = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

download.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/versions/{version}/download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\DownloadArtifactController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/download'
*/
download.url = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            version: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        version: args.version,
    }

    return download.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\DownloadArtifactController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/download'
*/
download.get = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\DownloadArtifactController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/download'
*/
download.head = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: download.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenShareController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/share'
*/
export const share = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: share.url(args, options),
    method: 'get',
})

share.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/versions/{version}/share',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\OpenShareController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/share'
*/
share.url = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            version: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        version: args.version,
    }

    return share.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\OpenShareController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/share'
*/
share.get = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: share.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenShareController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/share'
*/
share.head = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: share.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/artifacts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}'
*/
export const show = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}'
*/
show.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return show.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}'
*/
show.get = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}'
*/
show.head = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions/{version}'
*/
export const version = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: version.url(args, options),
    method: 'get',
})

version.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/versions/{version}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions/{version}'
*/
version.url = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            version: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        version: args.version,
    }

    return version.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions/{version}'
*/
version.get = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: version.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions/{version}'
*/
version.head = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: version.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/styles'
*/
export const styles = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: styles.url(args, options),
    method: 'get',
})

styles.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/styles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/styles'
*/
styles.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return styles.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/styles'
*/
styles.get = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: styles.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/styles'
*/
styles.head = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: styles.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/components'
*/
export const components = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: components.url(args, options),
    method: 'get',
})

components.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/components',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/components'
*/
components.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return components.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/components'
*/
components.get = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: components.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/components'
*/
components.head = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: components.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/components/{component}'
*/
export const component = (args: { artifact: string | number, component: string | number } | [artifact: string | number, component: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: component.url(args, options),
    method: 'get',
})

component.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/components/{component}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/components/{component}'
*/
component.url = (args: { artifact: string | number, component: string | number } | [artifact: string | number, component: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            component: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        component: args.component,
    }

    return component.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{component}', parsedArgs.component.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/components/{component}'
*/
component.get = (args: { artifact: string | number, component: string | number } | [artifact: string | number, component: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: component.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/components/{component}'
*/
component.head = (args: { artifact: string | number, component: string | number } | [artifact: string | number, component: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: component.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/rules'
*/
export const rules = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: rules.url(args, options),
    method: 'get',
})

rules.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/rules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/rules'
*/
rules.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return rules.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/rules'
*/
rules.get = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: rules.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/rules'
*/
rules.head = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: rules.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/source'
*/
export const source = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: source.url(args, options),
    method: 'get',
})

source.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/versions/{version}/source',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/source'
*/
source.url = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            version: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        version: args.version,
    }

    return source.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/source'
*/
source.get = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: source.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/source'
*/
source.head = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: source.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions'
*/
export const versions = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: versions.url(args, options),
    method: 'get',
})

versions.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/versions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions'
*/
versions.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return versions.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions'
*/
versions.get = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: versions.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/versions'
*/
versions.head = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: versions.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/comments'
*/
export const comments = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

comments.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/comments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/comments'
*/
comments.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return comments.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/comments'
*/
comments.get = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/artifacts/{artifact}/comments'
*/
comments.head = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: comments.url(args, options),
    method: 'head',
})

const artifacts = {
    screens: Object.assign(screens, screens),
    play: Object.assign(play, play),
    download: Object.assign(download, download),
    share: Object.assign(share, share),
    releases: Object.assign(releases, releases),
    links: Object.assign(links, links),
    design_systems: Object.assign(design_systems, design_systems),
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    version: Object.assign(version, version),
    styles: Object.assign(styles, styles),
    components: Object.assign(components, components),
    component: Object.assign(component, component),
    rules: Object.assign(rules, rules),
    source: Object.assign(source, source),
    versions: Object.assign(versions, versions),
    comments: Object.assign(comments, comments),
}

export default artifacts