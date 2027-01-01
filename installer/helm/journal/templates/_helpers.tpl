{{/* The settings every PHP service of the journal reads: the shared environment and its keys. */}}
{{- define "journal.php" -}}
envFrom:
  - configMapRef: {name: journal-environment}
  - secretRef: {name: journal-app}
  - secretRef: {name: journal-runtime}
env:
  - name: REDIS_PASSWORD
    valueFrom:
      secretKeyRef: {name: journal-redis, key: REDIS_PASSWORD}
{{- end }}

{{/* What every pod and job shares: no service account token, no service variables, the pull secret if named. */}}
{{- define "journal.job" -}}
automountServiceAccountToken: false
enableServiceLinks: false
{{- with .Values.pullSecret }}
imagePullSecrets: [{name: {{ . | quote }}}]
{{- end }}
{{- end }}

{{/* A pod of a service: with its priority. A job before the update has none, as Helm makes the class only after it. */}}
{{- define "journal.pod" -}}
{{- include "journal.job" . }}
{{- with .Values.priorityClass }}
priorityClassName: {{ . | quote }}
{{- end }}
{{- end }}

{{/* The host users reach the journal at, and its scheme: the domain's over HTTPS, or the address's as given. */}}
{{- define "journal.host" -}}
{{- if .Values.ingress.host }}{{ .Values.ingress.host }}{{ else }}{{ .Values.address | trimPrefix "http://" | trimPrefix "https://" | splitList ":" | first }}{{ end -}}
{{- end }}
{{/* The host with the port users reach it on, as the app writes it into its own addresses. */}}
{{- define "journal.authority" -}}
{{- if .Values.ingress.host }}{{ .Values.ingress.host }}{{ else }}{{ .Values.address | trimPrefix "http://" | trimPrefix "https://" | trimSuffix "/" }}{{ end -}}
{{- end }}
{{- define "journal.scheme" -}}
{{- if or .Values.ingress.host (hasPrefix "https:" .Values.address) }}https{{ else }}http{{ end -}}
{{- end }}

{{/* Every connection between the journal's own pods: from, to and port, each allowed at both ends. */}}
{{- define "journal.connections" -}}
{{- $connections := list
  (dict "name" "web-viewer" "from" "web" "to" "artifact-viewer" "port" 54718)
  (dict "name" "web-guest" "from" "web" "to" "artifact-viewer" "port" 54719)
  (dict "name" "viewer-postgres" "from" "artifact-viewer" "to" "postgres" "port" 5432)
  (dict "name" "web-journal" "from" "web" "to" "journal" "port" 54706)
  (dict "name" "web-app" "from" "web" "to" "app" "port" 54706)
  (dict "name" "web-hooks" "from" "web" "to" "hooks" "port" 54711)
  (dict "name" "app-hooks" "from" "app" "to" "hooks" "port" 54711)
  (dict "name" "journal-hooks" "from" "journal" "to" "hooks" "port" 54711)
  (dict "name" "hooks-app" "from" "hooks" "to" "app" "port" 54706)
  (dict "name" "hooks-journal" "from" "hooks" "to" "journal" "port" 54706)
  (dict "name" "hooks-postgres" "from" "hooks" "to" "postgres" "port" 5432)
  (dict "name" "web-file-edits" "from" "web" "to" "file-edits" "port" 54712)
  (dict "name" "file-edits-app" "from" "file-edits" "to" "app" "port" 54706)
  (dict "name" "file-edits-journal" "from" "file-edits" "to" "journal" "port" 54706)
  (dict "name" "web-connections" "from" "web" "to" "connections" "port" 54713)
  (dict "name" "journal-connections" "from" "journal" "to" "connections" "port" 54714)
  (dict "name" "connections-app" "from" "connections" "to" "app" "port" 54706)
  (dict "name" "connections-journal" "from" "connections" "to" "journal" "port" 54706)
  (dict "name" "app-reverb" "from" "app" "to" "reverb" "port" 54705)
  (dict "name" "app-postgres" "from" "app" "to" "postgres" "port" 5432)
  (dict "name" "app-redis" "from" "app" "to" "redis" "port" 6379)
  (dict "name" "web-reverb" "from" "web" "to" "reverb" "port" 54705)
  (dict "name" "journal-web" "from" "journal" "to" "web" "port" 54700)
  (dict "name" "tunnel-web" "from" "tunnel" "to" "web" "port" 54707)
  (dict "name" "journal-signals" "from" "journal" "to" "web" "port" 6379)
  (dict "name" "journal-reverb" "from" "journal" "to" "reverb" "port" 54705)
  (dict "name" "journal-postgres" "from" "journal" "to" "postgres" "port" 5432)
  (dict "name" "journal-redis" "from" "journal" "to" "redis" "port" 6379)
  (dict "name" "reverb-postgres" "from" "reverb" "to" "postgres" "port" 5432)
  (dict "name" "reverb-redis" "from" "reverb" "to" "redis" "port" 6379)
  (dict "name" "migrate-postgres" "from" "migrate" "to" "postgres" "port" 5432)
  (dict "name" "migrate-redis" "from" "migrate" "to" "redis" "port" 6379)
  (dict "name" "provision-postgres" "from" "provision" "to" "postgres" "port" 5432)
-}}
{{- $connections | toJson -}}
{{- end }}

{{/* Every address of the internet, without the private ranges and those the cluster closes. */}}
{{- define "journal.publicAddresses" -}}
- ipBlock:
    cidr: 0.0.0.0/0
    except:
      - 10.0.0.0/8
      - 172.16.0.0/12
      - 192.168.0.0/16
      - 169.254.0.0/16
      - 100.64.0.0/10
      - 127.0.0.0/8
      {{- range .Values.network.blockedRanges }}
      - {{ . }}
      {{- end }}
{{- end }}

{{/* The queue workers of the runtime pod, as a JSON list of each one's name and arguments. */}}
{{- define "journal.workers" -}}
{{- $workers := list (dict "name" "queue" "args" (list "php" "artisan" "queue:work" "--sleep=1" "--tries=3" "--backoff=5")) -}}
{{- $workers = append $workers (dict "name" "turns" "args" (list "php" "artisan" "journal:dispatch-turns")) -}}
{{- if .Values.engine.enabled }}{{ $workers = append $workers (dict "name" "engine" "args" (list "php" "artisan" "journal:engine")) }}{{ end -}}
{{- $workers = append $workers (dict "name" "signal-listener" "args" (list "php" "artisan" "journal:listen-signals")) -}}
{{- $workers = append $workers (dict "name" "background" "args" (list "php" "artisan" "journal:run-background")) -}}
{{- range $name := .Files.Get "workers.json" | fromJsonArray -}}
{{- $queue := first (splitList "-" $name) -}}
{{- $args := list "php" "-d" "opcache.enable_cli=0" ".docker/app/watch-line.php" $queue -}}
{{- if eq $queue "long" }}{{ $args = concat $args (list "files" "demos") }}{{ end -}}
{{- $workers = append $workers (dict "name" $name "args" $args) -}}
{{- end -}}
{{- $workers | toJson -}}
{{- end -}}

{{/* The folders of the work volume a worker and the agent daemon share, each at the path the agents' containers know. */}}
{{- define "journal.sharedFolders" -}}
{{- range $path := list "accounts" "session-skills" "uploads" "artifact-work" "driver-stdio" "project-docker" "projects" "backups/projects" }}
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
  {{- $tier := "worker" }}
  {{- if has .name (list "queue" "signal-listener") }}{{ $tier = "coreWorker" }}{{ end }}
  {{- if eq .name "turns" }}{{ $tier = "turns" }}{{ end }}
  {{- if eq .name "background" }}{{ $tier = "background" }}{{ end }}
  {{- if eq .name "long" }}{{ $tier = "long" }}{{ end }}
  resources: {{ index .root.Values.resources $tier | toJson }}
  {{- include "journal.php" .root | nindent 2 }}
    - {name: JOURNAL_WORKER_HEARTBEAT, value: /tmp/journal-worker/heartbeat}
    - {name: JOURNAL_TURN_WORKERS, value: {{ .root.Values.turnWorkers | quote }}}
    {{- if eq .name "background" }}
    - {name: JOURNAL_HOOK_WORKERS, value: {{ .root.Values.hookWorkers | quote }}}
    {{- end }}
  # A liveness check restarts only this worker; a readiness check would take the whole pod, the app included, off its
  # Service while one long job runs.
  livenessProbe:
    exec:
      command: {{ if has .name (list "queue" "turns" "signal-listener" "background") }}["php", ".docker/app/worker-health.php", "120"]{{ else }}["sh", "-c", "find /tmp/journal-worker/heartbeat -mmin -2 | grep -q ."]{{ end }}
    initialDelaySeconds: 60
    periodSeconds: 30
    failureThreshold: 6
  volumeMounts:
    - {name: start, mountPath: /opt/journal, readOnly: true}
    - {name: {{ .name }}-heartbeat, mountPath: /tmp/journal-worker}
    - {name: installation-data, subPath: sockets/agent-docker, mountPath: /run/agent-docker}
    - {name: installation-data, subPath: sockets/credentials, mountPath: /run/journal-credentials}
    - {name: journal-network, mountPath: /run/journal-network, readOnly: true}
    - {name: installation-data, mountPath: /app/storage/installation, readOnly: true}
    - {name: installation-data, subPath: requests, mountPath: /app/storage/installation/requests}
    {{- if eq .name "background" }}
    - {name: installation-data, subPath: tunnel-switch, mountPath: /app/storage/installation/tunnel-switch}
    - {name: work-data, subPath: tunnel-control, mountPath: /run/journal-tunnel, readOnly: true}
    {{- end }}
    {{- if eq .name "signal-listener" }}
    - {name: signals-key, mountPath: /run/journal-signals, readOnly: true}
    {{- end }}
    {{- if has .name (list "queue" "long") }}
    - {name: connections-keys, mountPath: /run/connections, readOnly: true}
    {{- end }}
    {{- if has .name (list "queue" "background" "long") }}
    - {name: work-data, subPath: machine-data, mountPath: /srv/journal/machine-data, readOnly: true}
    {{- end }}
    - {name: work-data, subPath: output, mountPath: /app/storage/app/process-output}
    - {name: work-data, subPath: exports, mountPath: /app/project-exports}
    - {name: work-data, subPath: artifacts, mountPath: /srv/journal/artifacts}
    - {name: work-data, subPath: artifact-releases, mountPath: /srv/journal/artifact-releases}
    - {name: work-data, subPath: shared-copies, mountPath: /srv/journal/shared-copies}
    {{- include "journal.sharedFolders" . | nindent 4 }}
{{- end }}

{{/* The app that answers the pages, in the runtime pod and in the copy beside it that takes over while either restarts. */}}
{{- define "journal.app" -}}
- name: app
  image: {{ .Values.images.app | quote }}
  imagePullPolicy: {{ .Values.pullPolicy }}
  command: ["sh", "/opt/journal/client.sh"]
  args: ["sh", ".docker/app/serve.sh"]
  resources: {{ .Values.resources.app | toJson }}
  {{- include "journal.php" . | nindent 2 }}
  ports: [{containerPort: 54706}]
  # Readiness must also answer before a migration hold is lifted.
  startupProbe:
    httpGet:
      path: /up
      port: 54706
      httpHeaders: [{name: Host, value: {{ include "journal.authority" . | quote }}}]
    periodSeconds: 5
    timeoutSeconds: 30
    failureThreshold: 60
  # A machine that starts everything at once answers slowly, which is no reason to take away the copy that answers.
  readinessProbe: {httpGet: {path: /up, port: 54706}, periodSeconds: 5, timeoutSeconds: 15, failureThreshold: 4}
  # A pod that goes is taken off its Service first, so no request reaches it any more.
  lifecycle: {preStop: {exec: {command: ["sleep", "5"]}}}
  volumeMounts:
    - {name: start, mountPath: /opt/journal, readOnly: true}
    - {name: release, mountPath: /app/.installed-commit, subPath: commit, readOnly: true}
    - {name: journal-network, mountPath: /run/journal-network, readOnly: true}
    - {name: connections-keys, mountPath: /run/connections, readOnly: true}
    - {name: work-data, subPath: machine-data, mountPath: /srv/journal/machine-data, readOnly: true}
    - {name: installation-data, subPath: sockets/agent-docker, mountPath: /run/agent-docker}
    - {name: installation-data, subPath: sockets/credentials, mountPath: /run/journal-credentials}
    - {name: installation-data, mountPath: /app/storage/installation, readOnly: true}
    {{- range $path := list "reset" "resources" "github-cli" "requests" "reports" "tunnel-switch" }}
    - {name: installation-data, subPath: {{ $path }}, mountPath: /app/storage/installation/{{ $path }}}
    {{- end }}
    - {name: work-data, subPath: output, mountPath: /app/storage/app/process-output}
    - {name: work-data, subPath: exports, mountPath: /app/project-exports}
    - {name: work-data, subPath: driver-stdio, mountPath: /srv/journal/driver-stdio, readOnly: true}
    {{- range $path := list "accounts" "session-skills" "uploads" "artifacts" "artifact-releases" "shared-copies" }}
    - {name: work-data, subPath: {{ $path }}, mountPath: /srv/journal/{{ $path }}}
    {{- end }}
    # When a link reaches a limit of the viewer, which the app shows.
    - {name: work-data, subPath: artifact-viewer, mountPath: /srv/journal/artifact-viewer, readOnly: true}
{{- end }}

{{/* The runtime pod answers while the app deployment starts. After handover only the ready new release answers. */}}
{{- define "journal.answering" -}}
{{- if eq .Values.stage "beside" }}journal-role: journal
{{- else if eq .Values.stage "update" }}journal-release: {{ .Values.release | default .Values.commit | quote }}
{{- else }}journal-answers: pages{{ end -}}
{{- end }}
