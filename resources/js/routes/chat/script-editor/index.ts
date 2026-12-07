import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/start'
*/
export const start = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

start.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/chat/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/start'
*/
start.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return start.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/start'
*/
start.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/start'
*/
const startForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/start'
*/
startForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

start.form = startForm

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
export const replace = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: replace.url(args, options),
    method: 'post',
})

replace.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/chat/{placement}/replace',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
replace.url = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            profile: args[0],
            placement: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
        placement: args.placement,
    }

    return replace.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace('{placement}', parsedArgs.placement.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
replace.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: replace.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
const replaceForm = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: replace.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
replaceForm.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: replace.url(args, options),
    method: 'post',
})

replace.form = replaceForm

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
export const remove = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(args, options),
    method: 'post',
})

remove.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/chat/{placement}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
remove.url = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            profile: args[0],
            placement: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
        placement: args.placement,
    }

    return remove.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace('{placement}', parsedArgs.placement.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
remove.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
const removeForm = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
removeForm.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, options),
    method: 'post',
})

remove.form = removeForm

const scriptEditor = {
    start: Object.assign(start, start),
    replace: Object.assign(replace, replace),
    remove: Object.assign(remove, remove),
}

export default scriptEditor