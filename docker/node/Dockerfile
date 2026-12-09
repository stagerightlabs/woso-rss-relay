FROM node:22-alpine

LABEL authors="Ryan Durham <ryan@stagerightlabs.com>"

RUN corepack enable

USER node

WORKDIR /var/www

CMD [ "pnpm", "dev" ]
