# Zijpalm live zetten

## Voor je begint

- Zorg dat je Artisan kunt draaien via SSH of het hostingpaneel. Gebruik HTTPS en zet alleen `public` open als webroot.
- Zet `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` en vul bij `APP_URL` de HTTPS-link van de site in. Laat `TRUSTED_PROXIES` leeg, tenzij je hosting je de IP-adressen van een reverse proxy geeft.
- Test de update op een teruggezette back-up met dezelfde MariaDB-versie en zonder echte koppelingen. Staan de twee migraties van `2026_05_27` met `blank_email` nog open? Bewaar eerst je aangepaste mailteksten.

## Live zetten

1. Draai `php artisan down`, pauzeer geplande taken en maak een actuele back-up.
2. Upload de geteste release via FileZilla. Laat `.env`, de bestaande `APP_KEY` en `storage` staan.
3. Draai `php artisan config:clear`, `php artisan migrate --force` en `php artisan optimize:clear`. Gebruik op live nooit `migrate:fresh` of `db:seed`.
4. Draai `php artisan up`. Test inloggen en een formulier. Zet de geplande taken pas weer aan als alles klopt.

Gaat het mis? Zet de site in onderhoud en zet de vorige geteste versie terug. Werkt die niet met de bijgewerkte database, gebruik dan de bijpassende back-up. Je kunt dan wijzigingen van na de back-up kwijtraken.
