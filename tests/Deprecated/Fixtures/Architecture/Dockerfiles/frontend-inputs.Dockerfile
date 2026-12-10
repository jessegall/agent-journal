FROM scratch AS frontend-sources
COPY --parents package.json resources/js /frontend/
COPY --parents resources /frontend/

FROM node:24-bookworm-slim AS frontend
COPY --from=frontend-sources /frontend/ /app/
RUN npm run build
