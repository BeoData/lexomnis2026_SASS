# LexOmnis Super Admin Panel

Odvojena Super Admin aplikacija za upravljanje multi-tenant SaaS platformom.

## Konfiguracija

U .env fajlu ove aplikacije podesi:

    TENANT_APP_URL=http://127.0.0.1:8001
    TENANT_APP_API_TOKEN=replace-with-a-long-random-secret

Isti TENANT_APP_API_TOKEN mora biti podešen u .env fajlu Tenant App aplikacije.
URL i API token se ne podešavaju kroz /settings i ne čuvaju se u tabeli settings.
Posle izmene .env fajla pokreni: php artisan config:clear

## Lokalno pokretanje

    php artisan serve --port=8000
    npm run dev

Super Admin je dostupan na http://127.0.0.1:8000.
Tenant App je dostupan na http://127.0.0.1:8001.
