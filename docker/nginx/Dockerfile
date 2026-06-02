FROM nginx:alpine

RUN mkdir -p /var/log/nginx/ \
    && touch /var/log/nginx/access.log /var/log/nginx/error.log \
    && mkdir -p /etc/nginx/sites-available/ /etc/nginx/sites-enabled/

COPY default.conf /etc/nginx/nginx.conf
COPY sites-available/task-tracker.local.conf /etc/nginx/sites-available/task-tracker.local.conf

RUN ln -sf /etc/nginx/sites-available/task-tracker.local.conf \
    /etc/nginx/sites-enabled/task-tracker.local.conf

CMD ["nginx", "-g", "daemon off;"]
