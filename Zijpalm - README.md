# Zijpalm

In Zijpalm regel je activiteiten, de webwinkel, Lief & Leed en de voetbalpoule op één plek.

## Lokaal starten

1. Gebruik PHP 8.2 of hoger, Composer en Node.js 22.19 of hoger. Draai `composer install` en `npm ci`.
2. Kopieer `.env.example` naar `.env`. Vul de gegevens van je lokale database in en draai `php artisan key:generate`.
3. Draai `php artisan migrate` en `php artisan storage:link`. Die link is alleen voor publieke uploads, niet voor de private documenten van het bestuur.
4. Start de app met `composer run dev`.

Wil je testdata? Stel `ADMIN_PASSWORD` in met minimaal 12 tekens en draai `php artisan migrate:fresh --seed` **alleen op een lokale wegwerpdatabase**. Dit wist alle tabellen en gegevens.

## Testen en live zetten

- Draai `php artisan test` en `npm run build`. Werk op een featurebranch en test het daarna samen op `dev`. Zet alleen geteste wijzigingen op `main`.
- Test met nepgegevens. `MAIL_MAILER=log` verstuurt niets, maar schrijft de mailtekst wel naar je lokale log. Voor de wachtrij en geplande taken, zoals toernooiherinneringen, moet de hosting elke minuut `php artisan schedule:run` draaien.
- Test SMTP, Power Automate en Mollie apart voordat je die echt aanzet. Een SEPA-bestand downloaden betekent nog niet dat de betaling is gedaan.
- Ga je live? Gebruik de checklist in [DEPLOYMENT.md](DEPLOYMENT.md).
