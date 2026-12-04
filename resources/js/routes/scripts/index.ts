import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import draft from './draft'
import runs from './runs'
/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
export const language = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: language.url(options),
    method: 'post',
})

language.definition = {
    methods: ["post"],
    url: '/profiles/language',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
language.url = (options?: RouteQueryOptions) => {
    return language.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
language.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: language.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
const languageForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: language.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
languageForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: language.url(options),
    method: 'post',
})

language.form = languageForm

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
export const profileScript = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profileScript.url(args, options),
    method: 'get',
})

profileScript.definition = {
    methods: ["get","head"],
    url: '/scripts/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScript.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return profileScript.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScript.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScript.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profileScript.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
const profileScriptForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScriptForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScriptForm.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profileScript.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

profileScript.form = profileScriptForm

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
export const checkDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkDraft.url(args, options),
    method: 'post',
})

checkDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
checkDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return checkDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
checkDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
const checkDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
checkDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkDraft.url(args, options),
    method: 'post',
})

checkDraft.form = checkDraftForm

/**
* @see \App\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
export const editDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: editDraft.url(args, options),
    method: 'post',
})

editDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/edit',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
editDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return editDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
editDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: editDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
const editDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: editDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
editDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: editDraft.url(args, options),
    method: 'post',
})

editDraft.form = editDraftForm

/**
* @see \App\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
export const saveRevision = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveRevision.url(args, options),
    method: 'post',
})

saveRevision.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/publish',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
saveRevision.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return saveRevision.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
saveRevision.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveRevision.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
const saveRevisionForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveRevision.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
saveRevisionForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveRevision.url(args, options),
    method: 'post',
})

saveRevision.form = saveRevisionForm

/**
* @see \App\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
export const testDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testDraft.url(args, options),
    method: 'post',
})

testDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
testDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return testDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
testDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
const testDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
testDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testDraft.url(args, options),
    method: 'post',
})

testDraft.form = testDraftForm

/**
* @see \App\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
export const cancelTest = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelTest.url(args, options),
    method: 'post',
})

cancelTest.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/runs/{run}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
cancelTest.url = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            profile: args[0],
            run: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
        run: args.run,
    }

    return cancelTest.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
cancelTest.post = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelTest.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
const cancelTestForm = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelTest.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
cancelTestForm.post = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelTest.url(args, options),
    method: 'post',
})

cancelTest.form = cancelTestForm

/**
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
export const saveDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveDraft.url(args, options),
    method: 'post',
})

saveDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
saveDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return saveDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
saveDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
const saveDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
saveDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveDraft.url(args, options),
    method: 'post',
})

saveDraft.form = saveDraftForm

const scripts = {
    draft: Object.assign(draft, draft),
    language: Object.assign(language, language),
    runs: Object.assign(runs, runs),
    profileScript: Object.assign(profileScript, profileScript),
    checkDraft: Object.assign(checkDraft, checkDraft),
    editDraft: Object.assign(editDraft, editDraft),
    saveRevision: Object.assign(saveRevision, saveRevision),
    testDraft: Object.assign(testDraft, testDraft),
    cancelTest: Object.assign(cancelTest, cancelTest),
    saveDraft: Object.assign(saveDraft, saveDraft),
}

export default scripts