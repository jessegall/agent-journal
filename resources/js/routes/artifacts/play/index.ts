import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
export const page = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: page.url(options),
    method: 'get',
})

page.definition = {
    methods: ["get","post","head"],
    url: '/play',
} satisfies RouteDefinition<["get","post","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
page.url = (options?: RouteQueryOptions) => {
    return page.definition.url + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
page.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: page.url(options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
page.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: page.url(options),
    method: 'post',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
page.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: page.url(options),
    method: 'head',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
export const screen = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: screen.url(options),
    method: 'get',
})

screen.definition = {
    methods: ["get","post","head"],
    url: '/play/screen',
} satisfies RouteDefinition<["get","post","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
screen.url = (options?: RouteQueryOptions) => {
    return screen.definition.url + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
screen.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: screen.url(options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
screen.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: screen.url(options),
    method: 'post',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
screen.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: screen.url(options),
    method: 'head',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ProbePlayWallController::__invoke
* @route '/play/probe/{probe}'
*/
export const probe = (args: { probe: string | number } | [probe: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: probe.url(args, options),
    method: 'get',
})

probe.definition = {
    methods: ["get","head"],
    url: '/play/probe/{probe}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\ProbePlayWallController::__invoke
* @route '/play/probe/{probe}'
*/
probe.url = (args: { probe: string | number } | [probe: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { probe: args }
    }

    if (Array.isArray(args)) {
        args = {
            probe: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        probe: args.probe,
    }

    return probe.definition.url
            .replace('{probe}', parsedArgs.probe.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\ProbePlayWallController::__invoke
* @route '/play/probe/{probe}'
*/
probe.get = (args: { probe: string | number } | [probe: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: probe.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ProbePlayWallController::__invoke
* @route '/play/probe/{probe}'
*/
probe.head = (args: { probe: string | number } | [probe: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: probe.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Artifacts\Http\Controllers\AskToPlayController::__invoke
* @route '/artifacts/{artifact}/play'
*/
export const ask = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ask.url(args, options),
    method: 'post',
})

ask.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/play',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\AskToPlayController::__invoke
* @route '/artifacts/{artifact}/play'
*/
ask.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ask.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\AskToPlayController::__invoke
* @route '/artifacts/{artifact}/play'
*/
ask.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ask.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Artifacts\Http\Controllers\FollowPlayLinkController::__invoke
* @route '/artifacts/{artifact}/play/follow'
*/
export const follow = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: follow.url(args, options),
    method: 'post',
})

follow.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/play/follow',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\FollowPlayLinkController::__invoke
* @route '/artifacts/{artifact}/play/follow'
*/
follow.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return follow.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\FollowPlayLinkController::__invoke
* @route '/artifacts/{artifact}/play/follow'
*/
follow.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: follow.url(args, options),
    method: 'post',
})

const play = {
    page: Object.assign(page, page),
    screen: Object.assign(screen, screen),
    probe: Object.assign(probe, probe),
    ask: Object.assign(ask, ask),
    follow: Object.assign(follow, follow),
}

export default play