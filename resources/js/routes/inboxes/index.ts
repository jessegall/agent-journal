import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import messages from './messages'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/inboxes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
export const show = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/inboxes/{inbox}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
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
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
show.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
show.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
const showForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
showForm.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
showForm.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
export const update = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/inboxes/{inbox}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
update.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return update.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
update.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
const updateForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
updateForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

update.form = updateForm

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
export const remove = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(args, options),
    method: 'post',
})

remove.definition = {
    methods: ["post"],
    url: '/inboxes/{inbox}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
remove.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return remove.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
remove.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
const removeForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
removeForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, options),
    method: 'post',
})

remove.form = removeForm

const inboxes = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
    remove: Object.assign(remove, remove),
    messages: Object.assign(messages, messages),
}

export default inboxes