FROM php AS console
COPY . .
RUN composer dump-autoload --optimize
FROM console AS app
RUN mkdir -p storage/app
FROM node AS frontend-sources
COPY . .
RUN mkdir /frontend && cp -R --parents resources /frontend
