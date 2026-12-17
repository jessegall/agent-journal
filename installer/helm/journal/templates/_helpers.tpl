{{/* The settings every PHP service of the journal reads: the shared environment and its keys. */}}
{{- define "journal.php" -}}
envFrom:
  - configMapRef: {name: journal-environment}
  - secretRef: {name: journal-app}
  - secretRef: {name: journal-database}
env:
  - name: REDIS_PASSWORD
    valueFrom:
      secretKeyRef: {name: journal-redis, key: REDIS_PASSWORD}
{{- end }}

{{/* What every pod of the journal shares: no service account token, no service variables, the pull secret if named. */}}
{{- define "journal.pod" -}}
automountServiceAccountToken: false
enableServiceLinks: false
{{- with .Values.pullSecret }}
imagePullSecrets: [{name: {{ . | quote }}}]
{{- end }}
{{- end }}

{{/* The queue workers of the runtime pod, as a JSON list of each one's name and arguments. */}}
{{- define "journal.workers" -}}
{{- $workers := list (dict "name" "queue" "args" (list "php" "artisan" "queue:work" "--tries=3" "--backoff=5")) -}}
{{- range $i := until (int .Values.turnWorkers) -}}
{{- $workers = append $workers (dict "name" (printf "turns-%d" $i) "args" (list "php" "artisan" "queue:work" "turns" "--timeout=0" "--sleep=1")) -}}
{{- end -}}
{{- range $name := list "images-0" "images-1" "signins" -}}
{{- $queue := first (splitList "-" $name) -}}
{{- $workers = append $workers (dict "name" $name "args" (list "php" "artisan" "queue:work" $queue "--tries=1" "--timeout=1830" "--sleep=1")) -}}
{{- end -}}
{{- $workers | toJson -}}
{{- end -}}

{{/* The folders of the work volume a worker and the agent daemon share, each at the path the agents' containers know. */}}
{{- define "journal.sharedFolders" -}}
{{- range $path := list "accounts" "session-skills" "uploads" "driver-stdio" "project-docker" "projects" "backups/projects" }}
- {name: work-data, subPath: {{ $path }}, mountPath: /srv/journal/{{ $path }}}
{{- end }}
{{- end }}

{{/* One queue worker of the runtime pod. */}}
{{- define "journal.worker" -}}
- name: {{ .name }}
  image: {{ .root.Values.images.app | quote }}
  imagePullPolicy: {{ .root.Values.pullPolicy }}
  command: ["sh", "/opt/journal/client.sh"]
  args: {{ .args | toJson }}
  {{- include "journal.php" .root | nindent 2 }}
    - {name: JOURNAL_WORKER_HEARTBEAT, value: /tmp/journal-worker/heartbeat}
  # A liveness check restarts only this worker; a readiness check would take the whole pod, the app included, off its
  # Service while one long job runs.
  livenessProbe:
    exec:
      command: {{ if eq .name "queue" }}["php", ".docker/app/worker-health.php", "120"]{{ else }}["grep", "-q", "queue:work", "/proc/1/cmdline"]{{ end }}
    initialDelaySeconds: 60
    periodSeconds: 30
    failureThreshold: 6
  volumeMounts:
    - {name: start, mountPath: /opt/journal, readOnly: true}
    - {name: {{ .name }}-heartbeat, mountPath: /tmp/journal-worker}
    - {name: agent-docker-socket, mountPath: /run/agent-docker}
    - {name: credentials-socket, mountPath: /run/journal-credentials}
    - {name: journal-network, mountPath: /run/journal-network, readOnly: true}
    - {name: installation-data, mountPath: /app/storage/installation, readOnly: true}
    - {name: work-data, subPath: output, mountPath: /app/storage/app/process-output}
    - {name: work-data, subPath: exports, mountPath: /app/project-exports}
    {{- include "journal.sharedFolders" . | nindent 4 }}
{{- end }}
