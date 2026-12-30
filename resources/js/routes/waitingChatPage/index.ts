import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\MarkWaitingChatPageController::__invoke
* @route '/waiting-chat-page'
*/
export const mark = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: mark.url(options),
    method: 'post',
})

mark.definition = {
    methods: ["post"],
    url: '/waiting-chat-page',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\MarkWaitingChatPageController::__invoke
* @route '/waiting-chat-page'
*/
mark.url = (options?: RouteQueryOptions) => {
    return mark.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\MarkWaitingChatPageController::__invoke
* @route '/waiting-chat-page'
*/
mark.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: mark.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\LeaveWaitingChatPageController::__invoke
* @route '/waiting-chat-page/leave'
*/
export const leave = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(options),
    method: 'post',
})

leave.definition = {
    methods: ["post"],
    url: '/waiting-chat-page/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\LeaveWaitingChatPageController::__invoke
* @route '/waiting-chat-page/leave'
*/
leave.url = (options?: RouteQueryOptions) => {
    return leave.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\LeaveWaitingChatPageController::__invoke
* @route '/waiting-chat-page/leave'
*/
leave.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(options),
    method: 'post',
})

const waitingChatPage = {
    mark: Object.assign(mark, mark),
    leave: Object.assign(leave, leave),
}

export default waitingChatPage