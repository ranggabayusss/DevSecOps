# syntax=docker/dockerfile:1.7

# Production image for the Nginx web tier. Runs as the non-root nginx user on
# port 8080 and contains only the compiled public assets and hardened config.

FROM node:22-alpine AS assets

WORKDIR /src

COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts

COPY resources ./resources
COPY vite.config.js ./
COPY public ./public
RUN npm run build

FROM nginxinc/nginx-unprivileged:1.29-alpine AS final

COPY --chown=101:101 public /var/www/html/public
COPY --from=assets --chown=101:101 /src/public/build /var/www/html/public/build
COPY --chown=101:101 docker/production/nginx.conf /etc/nginx/conf.d/default.conf

USER 101

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -q --spider http://127.0.0.1:8080/robots.txt || exit 1

# Skip the upstream entrypoint scripts: the hardened config is baked in and
# the root filesystem is read-only in Kubernetes.
ENTRYPOINT ["nginx"]
CMD ["-g", "daemon off;"]
