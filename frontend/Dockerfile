# Frontend image, two stages:
#   1) build  - Node installs packages and runs the production Vite build
#   2) serve  - nginx serves the built files and forwards /api/* to the backend container
FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
# No VITE_API_BASE_URL here: the app calls relative /api/..., which nginx proxies to the backend.
RUN npm run build

FROM nginx:stable-alpine
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html
EXPOSE 80
