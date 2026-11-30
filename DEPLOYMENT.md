# Zijpalm live zetten

## Voor je begint

- Zorg dat je Artisan kunt draaien via SSH of het hostingpaneel. Gebruik HTTPS en zet alleen `public` open als webroot.
- Zet `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` en vul bij `APP_URL` de HTTPS-link van de site in. Laat `TRUSTED_PROXIES` leeg, tenzij je hosting je de IP-adressen van een reverse proxy geeft.
- Laat de webserver alleen de bedoelde hostnaam accepteren. Gebruik je een reverse proxy? Laat die doorgestuurde headers zelf instellen in plaats van ze van de bezoeker over te nemen. Inlog-, reset- en nieuwe betaallinks gebruiken de waarde van `APP_URL`.
- Bouw de frontend voor de release en installeer PHP-pakketten voor productie met `composer install --no-dev`. Testpakketten horen niet op de live server.
- Test de update op een teruggezette back-up met dezelfde MariaDB-versie en zonder echte koppelingen. Staan de twee migraties van `2026_05_27` met `blank_email` nog open? Bewaar eerst je aangepaste mailteksten.

## Live zetten

1. Draai `php artisan down`, pauzeer geplande taken en maak een actuele back-up.
2. Upload de geteste release via SFTP, niet via gewone FTP. Laat `.env`, de bestaande `APP_KEY` en `storage` staan. Bewaar back-ups buiten de webroot.
3. Draai `php artisan config:clear`, `php artisan migrate --force` en `php artisan optimize:clear`. Gebruik op live nooit `migrate:fresh` of `db:seed`.
4. Draai `php artisan up`. Controleer HTTPS, inloggen en een formulier. Controleer ook met een gewoon testlid dat beheer, downloads en exports niet toegankelijk zijn. Controleer via de browser dat de sessiecookie `Secure`, `HttpOnly` en `SameSite` heeft en dat privépagina's en downloads van Lief & Leed niet gecachet worden. Zet de geplande taken pas weer aan als alles klopt.

Gaat het mis? Zet de site in onderhoud en zet de vorige geteste versie terug. Werkt die niet met de bijgewerkte database, gebruik dan de bijpassende back-up. Je kunt dan wijzigingen van na de back-up kwijtraken.

Lokale tests gebruiken testmail en testbetalingen. Controleer echte mailbezorging, Mollie, Power Automate en de bankverwerking apart in de afgesproken testomgeving voordat je ze in gebruik neemt.

Het openbare ideeënformulier accepteert geen bijlagen meer. Bestaande bijlagen zijn niet automatisch verwijderd; beoordeel met de beheerder wat je volgens de bewaartermijn moet opruimen. Oude betaallinks zonder handtekening tonen bij terugkomst geen betaalstatus meer. De verwerking via Mollie blijft daarvan losstaan.
