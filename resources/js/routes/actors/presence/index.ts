import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
export const heartbeat = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: heartbeat.url(options),
    method: 'post',
})

heartbeat.definition = {
    methods: ["post"],
    url: '/presence/heartbeat',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
heartbeat.url = (options?: RouteQueryOptions) => {
    return heartbeat.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
heartbeat.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: heartbeat.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
const heartbeatForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: heartbeat.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Actors\RecordUserHeartbeatController::__invoke
* @see app/Http/Controllers/Actors/RecordUserHeartbeatController.php:18
* @route '/presence/heartbeat'
*/
heartbeatForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: heartbeat.url(options),
    method: 'post',
})

heartbeat.form = heartbeatForm

const presence = {
    heartbeat: Object.assign(heartbeat, heartbeat),
}

export default presence