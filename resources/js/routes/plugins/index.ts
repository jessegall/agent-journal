import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import releases from './releases'
import projects from './projects'
import checks from './checks'
import dashboards from './dashboards'
import findings from './findings'
import copies from './copies'
import add from './add'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/plugins',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}'
*/
export const show = (args: { plugin: string | number } | [plugin: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/plugins/{plugin}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}'
*/
show.url = (args: { plugin: string | number } | [plugin: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { plugin: args }
    }

    if (Array.isArray(args)) {
        args = {
            plugin: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plugin: args.plugin,
    }

    return show.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}'
*/
show.get = (args: { plugin: string | number } | [plugin: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}'
*/
show.head = (args: { plugin: string | number } | [plugin: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const plugins = {
    releases: Object.assign(releases, releases),
    projects: Object.assign(projects, projects),
    checks: Object.assign(checks, checks),
    dashboards: Object.assign(dashboards, dashboards),
    findings: Object.assign(findings, findings),
    copies: Object.assign(copies, copies),
    index: Object.assign(index, index),
    add: Object.assign(add, add),
    show: Object.assign(show, show),
}

export default plugins