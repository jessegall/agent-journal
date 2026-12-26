import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import cards from './cards'
import uploads from './uploads'
import messages from './messages'
import lostMessages from './lost-messages'
import agent from './agent'
import agentMessages from './agent-messages'
import terminal136e25 from './terminal'
import processes4c5c32 from './processes'
import tasks4ff2c7 from './tasks'
import plansDaef78 from './plans'
import notes9e663f from './notes'
import documentsC2fd24 from './documents'
import questions21d3d2 from './questions'
import memoriesA341ad from './memories'
import plugins from './plugins'
/**
* @see \Domain\Chat\Http\Controllers\OpenLastChatController::__invoke
* @route '/last-chat'
*/
export const last = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: last.url(options),
    method: 'get',
})

last.definition = {
    methods: ["get","head"],
    url: '/last-chat',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\OpenLastChatController::__invoke
* @route '/last-chat'
*/
last.url = (options?: RouteQueryOptions) => {
    return last.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\OpenLastChatController::__invoke
* @route '/last-chat'
*/
last.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: last.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\OpenLastChatController::__invoke
* @route '/last-chat'
*/
last.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: last.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @route '/chats'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/chats',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @route '/chats'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @route '/chats'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\OpenChatController::__invoke
* @route '/chats/{inbox}/open'
*/
export const open = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: open.url(args, options),
    method: 'post',
})

open.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/open',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\OpenChatController::__invoke
* @route '/chats/{inbox}/open'
*/
open.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return open.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\OpenChatController::__invoke
* @route '/chats/{inbox}/open'
*/
open.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: open.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReadChatMessagesController::__invoke
* @route '/chats/{inbox}/read'
*/
export const read = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read.url(args, options),
    method: 'post',
})

read.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReadChatMessagesController::__invoke
* @route '/chats/{inbox}/read'
*/
read.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return read.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReadChatMessagesController::__invoke
* @route '/chats/{inbox}/read'
*/
read.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\MoveChatTabController::__invoke
* @route '/chats/{inbox}/move'
*/
export const move = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: move.url(args, options),
    method: 'post',
})

move.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/move',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\MoveChatTabController::__invoke
* @route '/chats/{inbox}/move'
*/
move.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return move.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\MoveChatTabController::__invoke
* @route '/chats/{inbox}/move'
*/
move.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: move.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabController::__invoke
* @route '/chats/{inbox}/close'
*/
export const close = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: close.url(args, options),
    method: 'post',
})

close.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/close',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabController::__invoke
* @route '/chats/{inbox}/close'
*/
close.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return close.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabController::__invoke
* @route '/chats/{inbox}/close'
*/
close.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: close.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\KeepOnlyChatTabController::__invoke
* @route '/chats/{inbox}/close-others'
*/
export const closeOthers = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: closeOthers.url(args, options),
    method: 'post',
})

closeOthers.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/close-others',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\KeepOnlyChatTabController::__invoke
* @route '/chats/{inbox}/close-others'
*/
closeOthers.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return closeOthers.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\KeepOnlyChatTabController::__invoke
* @route '/chats/{inbox}/close-others'
*/
closeOthers.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: closeOthers.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\PinChatTabController::__invoke
* @route '/chats/{inbox}/pin'
*/
export const pin = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: pin.url(args, options),
    method: 'post',
})

pin.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/pin',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\PinChatTabController::__invoke
* @route '/chats/{inbox}/pin'
*/
pin.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return pin.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\PinChatTabController::__invoke
* @route '/chats/{inbox}/pin'
*/
pin.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: pin.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\UnpinChatTabController::__invoke
* @route '/chats/{inbox}/unpin'
*/
export const unpin = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unpin.url(args, options),
    method: 'post',
})

unpin.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/unpin',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\UnpinChatTabController::__invoke
* @route '/chats/{inbox}/unpin'
*/
unpin.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return unpin.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\UnpinChatTabController::__invoke
* @route '/chats/{inbox}/unpin'
*/
unpin.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unpin.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AddChatFavoriteController::__invoke
* @route '/chats/{inbox}/favorite'
*/
export const favorite = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: favorite.url(args, options),
    method: 'post',
})

favorite.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/favorite',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\AddChatFavoriteController::__invoke
* @route '/chats/{inbox}/favorite'
*/
favorite.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return favorite.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AddChatFavoriteController::__invoke
* @route '/chats/{inbox}/favorite'
*/
favorite.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: favorite.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\RemoveChatFavoriteController::__invoke
* @route '/chats/{inbox}/unfavorite'
*/
export const unfavorite = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unfavorite.url(args, options),
    method: 'post',
})

unfavorite.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/unfavorite',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\RemoveChatFavoriteController::__invoke
* @route '/chats/{inbox}/unfavorite'
*/
unfavorite.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return unfavorite.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\RemoveChatFavoriteController::__invoke
* @route '/chats/{inbox}/unfavorite'
*/
unfavorite.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unfavorite.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @route '/chats/{inbox}/rename'
*/
export const rename = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rename.url(args, options),
    method: 'post',
})

rename.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/rename',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @route '/chats/{inbox}/rename'
*/
rename.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return rename.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @route '/chats/{inbox}/rename'
*/
rename.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rename.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatController::__invoke
* @route '/chats/{inbox}/delete'
*/
export const deleteMethod = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

deleteMethod.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/delete',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatController::__invoke
* @route '/chats/{inbox}/delete'
*/
deleteMethod.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return deleteMethod.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatController::__invoke
* @route '/chats/{inbox}/delete'
*/
deleteMethod.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ArchiveChatController::__invoke
* @route '/chats/{inbox}/archive'
*/
export const archive = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: archive.url(args, options),
    method: 'post',
})

archive.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/archive',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ArchiveChatController::__invoke
* @route '/chats/{inbox}/archive'
*/
archive.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return archive.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ArchiveChatController::__invoke
* @route '/chats/{inbox}/archive'
*/
archive.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: archive.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\UnarchiveChatController::__invoke
* @route '/chats/{inbox}/unarchive'
*/
export const unarchive = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unarchive.url(args, options),
    method: 'post',
})

unarchive.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/unarchive',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\UnarchiveChatController::__invoke
* @route '/chats/{inbox}/unarchive'
*/
unarchive.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return unarchive.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\UnarchiveChatController::__invoke
* @route '/chats/{inbox}/unarchive'
*/
unarchive.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unarchive.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/new'
*/
export const newMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

newMethod.definition = {
    methods: ["get","head"],
    url: '/chats/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/new'
*/
newMethod.url = (options?: RouteQueryOptions) => {
    return newMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/new'
*/
newMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/new'
*/
newMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}'
*/
export const show = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}'
*/
show.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return show.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}'
*/
show.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}'
*/
show.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/activity'
*/
export const activity = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

activity.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/activity',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/activity'
*/
activity.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return activity.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/activity'
*/
activity.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/activity'
*/
activity.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: activity.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/terminal'
*/
export const terminal = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

terminal.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/terminal',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/terminal'
*/
terminal.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return terminal.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/terminal'
*/
terminal.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/terminal'
*/
terminal.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: terminal.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/processes'
*/
export const processes = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: processes.url(args, options),
    method: 'get',
})

processes.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/processes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/processes'
*/
processes.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return processes.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/processes'
*/
processes.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: processes.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/processes'
*/
processes.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: processes.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/file-edits'
*/
export const fileEdits = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: fileEdits.url(args, options),
    method: 'get',
})

fileEdits.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/file-edits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/file-edits'
*/
fileEdits.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return fileEdits.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/file-edits'
*/
fileEdits.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: fileEdits.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/file-edits'
*/
fileEdits.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: fileEdits.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/tasks'
*/
export const tasks = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tasks.url(args, options),
    method: 'get',
})

tasks.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/tasks',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/tasks'
*/
tasks.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return tasks.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/tasks'
*/
tasks.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tasks.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/tasks'
*/
tasks.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: tasks.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/plans'
*/
export const plans = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plans.url(args, options),
    method: 'get',
})

plans.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/plans'
*/
plans.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return plans.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/plans'
*/
plans.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plans.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/plans'
*/
plans.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: plans.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/notes'
*/
export const notes = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: notes.url(args, options),
    method: 'get',
})

notes.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/notes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/notes'
*/
notes.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return notes.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/notes'
*/
notes.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: notes.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/notes'
*/
notes.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: notes.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/documents'
*/
export const documents = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documents.url(args, options),
    method: 'get',
})

documents.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/documents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/documents'
*/
documents.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return documents.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/documents'
*/
documents.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documents.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/documents'
*/
documents.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: documents.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/questions'
*/
export const questions = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: questions.url(args, options),
    method: 'get',
})

questions.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/questions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/questions'
*/
questions.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return questions.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/questions'
*/
questions.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: questions.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/questions'
*/
questions.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: questions.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/memories'
*/
export const memories = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: memories.url(args, options),
    method: 'get',
})

memories.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/memories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/memories'
*/
memories.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return memories.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/memories'
*/
memories.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: memories.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/memories'
*/
memories.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: memories.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/subagents'
*/
export const subagents = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: subagents.url(args, options),
    method: 'get',
})

subagents.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/subagents'
*/
subagents.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return subagents.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/subagents'
*/
subagents.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: subagents.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/subagents'
*/
subagents.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: subagents.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/settings'
*/
export const settings = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(args, options),
    method: 'get',
})

settings.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/settings'
*/
settings.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return settings.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/settings'
*/
settings.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/settings'
*/
settings.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/integrations'
*/
export const integrations = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: integrations.url(args, options),
    method: 'get',
})

integrations.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/integrations'
*/
integrations.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return integrations.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/integrations'
*/
integrations.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: integrations.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/integrations'
*/
integrations.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: integrations.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/automations'
*/
export const automations = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: automations.url(args, options),
    method: 'get',
})

automations.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/automations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/automations'
*/
automations.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return automations.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/automations'
*/
automations.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: automations.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/automations'
*/
automations.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: automations.url(args, options),
    method: 'head',
})

const chats = {
    last: Object.assign(last, last),
    store: Object.assign(store, store),
    cards: Object.assign(cards, cards),
    open: Object.assign(open, open),
    read: Object.assign(read, read),
    move: Object.assign(move, move),
    close: Object.assign(close, close),
    closeOthers: Object.assign(closeOthers, closeOthers),
    pin: Object.assign(pin, pin),
    unpin: Object.assign(unpin, unpin),
    favorite: Object.assign(favorite, favorite),
    unfavorite: Object.assign(unfavorite, unfavorite),
    uploads: Object.assign(uploads, uploads),
    rename: Object.assign(rename, rename),
    settings: Object.assign(settings, settings),
    delete: Object.assign(deleteMethod, deleteMethod),
    messages: Object.assign(messages, messages),
    lostMessages: Object.assign(lostMessages, lostMessages),
    agent: Object.assign(agent, agent),
    archive: Object.assign(archive, archive),
    unarchive: Object.assign(unarchive, unarchive),
    index: Object.assign(index, index),
    new: Object.assign(newMethod, newMethod),
    show: Object.assign(show, show),
    activity: Object.assign(activity, activity),
    subagents: Object.assign(subagents, subagents),
    agentMessages: Object.assign(agentMessages, agentMessages),
    terminal: Object.assign(terminal, terminal136e25),
    processes: Object.assign(processes, processes4c5c32),
    fileEdits: Object.assign(fileEdits, fileEdits),
    tasks: Object.assign(tasks, tasks4ff2c7),
    plans: Object.assign(plans, plansDaef78),
    notes: Object.assign(notes, notes9e663f),
    documents: Object.assign(documents, documentsC2fd24),
    questions: Object.assign(questions, questions21d3d2),
    memories: Object.assign(memories, memoriesA341ad),
    plugins: Object.assign(plugins, plugins),
    integrations: Object.assign(integrations, integrations),
    automations: Object.assign(automations, automations),
}

export default chats