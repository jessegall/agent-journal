import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
import subjects from './subjects'
import guide from './guide'
import toolsD59410 from './tools'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/tools'
*/
export const tools = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tools.url(options),
    method: 'get',
})

tools.definition = {
    methods: ["get","head"],
    url: '/help/tools',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/tools'
*/
tools.url = (options?: RouteQueryOptions) => {
    return tools.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/tools'
*/
tools.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tools.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/tools'
*/
tools.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: tools.url(options),
    method: 'head',
})

const help = {
    subjects: Object.assign(subjects, subjects),
    guide: Object.assign(guide, guide),
    tools: Object.assign(tools, toolsD59410),
}

export default help