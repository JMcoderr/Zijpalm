<x-layouts.auth>
    <div class="space-y-6">
        <x-auth-header
            :title="__('Lief & Leed: stap-voor-stap uitleg')"
            :description="__('Een praktische handleiding voor gewone beheerders en superbeheerders.')"
        />

        <section class="space-y-2 rounded-lg bg-zinc-50 p-4">
            <h2 class="font-semibold text-zinc-900">Kort samengevat</h2>
            <p class="text-sm text-zinc-700">
                Een medewerker dient een aanvraag in. Een beheerder controleert en beoordeelt die aanvraag.
                Een superbeheerder maakt daarna, als dat nodig is, een betaalbestand voor de bank.
                De betaling zelf wordt altijd in de bankomgeving uitgevoerd.
            </p>
        </section>

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">1. Inloggen bij Lief & Leed</h2>
            <ol class="space-y-2 text-sm text-zinc-700">
                <li>1. Vul je werk-e-mailadres in op de inlogpagina en vraag een inloglink aan.</li>
                <li>2. Open de e-mail en klik op de persoonlijke link. Deze link is vijf minuten geldig en kan maar één keer worden gebruikt.</li>
                <li>3. Bevestig op de pagina dat je wilt inloggen. Je sessie blijft maximaal 24 uur actief.</li>
            </ol>
        </section>

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">2. Een aanvraag indienen</h2>
            <p class="text-sm text-zinc-700">
                Dit kan een medewerker doen en dit kan ook door een beheerder worden gedaan.
            </p>
            <ol class="space-y-2 text-sm text-zinc-700">
                <li>1. Kies <strong>Nieuwe aanvraag</strong>.</li>
                <li>2. Selecteer het juiste lid en de gelegenheid waarvoor de aanvraag is.</li>
                <li>3. Vul de rekeningnaam en het IBAN van de ontvanger zorgvuldig in.</li>
                <li>4. Controleer de gegevens en dien de aanvraag in. De aanvrager krijgt bericht nadat de aanvraag is beoordeeld.</li>
            </ol>
            <p class="text-sm text-zinc-700">
                Het IBAN wordt versleuteld opgeslagen. Het wordt verwijderd nadat de betaling is bevestigd.
                Deel bankgegevens niet buiten de mensen die ze voor de betaling nodig hebben.
            </p>
        </section>

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">3. Aanvragen beoordelen - gewone beheerder en superbeheerder</h2>
            <ol class="space-y-2 text-sm text-zinc-700">
                <li>1. Open <strong>Aanvragen beoordelen</strong> om de open aanvragen te bekijken.</li>
                <li>2. Controleer het lid, de gelegenheid en het bedrag.</li>
                <li>3. Kies <strong>Goedkeuren</strong> als alles klopt. Kies <strong>Afwijzen</strong> als de aanvraag niet klopt; een reden invullen is optioneel.</li>
            </ol>
            <p class="text-sm text-zinc-700">
                Goedgekeurde aanvragen gaan naar het betaaloverzicht. Een afgewezen aanvraag komt daar niet in.
            </p>
        </section>

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">4. De openbare deelnemerslink aanpassen - gewone beheerder en superbeheerder</h2>
            <ol class="space-y-2 text-sm text-zinc-700">
                <li>1. Open <strong>Lief & Leed-instellingen</strong>.</li>
                <li>2. Vul de volledige deelnemerslink in, inclusief <code>https://</code>.</li>
                <li>3. Sla de link op en open hem daarna via <strong>Huidige deelnemerslink openen</strong> om te controleren.</li>
            </ol>
            <p class="text-sm text-zinc-700">
                Deze link wordt op de openbare Lief & Leed-pagina getoond. Het wijzigen ervan verandert geen aanvragen of leden.
            </p>
        </section>

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">5. Leden beheren - alleen superbeheerder</h2>
            <ul class="space-y-2 text-sm text-zinc-700">
                <li>Voeg een lid handmatig toe of importeer het HR-Excelbestand (.xlsx). Het personeelsnummer staat in de kolom Mdw. Je kunt ook de ledenexport als sjabloon gebruiken: laat de kolomkoppen staan en laat alleen nieuwe leden met een uniek personeelsnummer in het bestand staan.</li>
                <li>Voor een UTF-8-CSV gebruik je de kolommen <code>full_name,email,dob,years_of_service</code> en datums als <code>JJJJ-MM-DD</code>.</li>
                <li>Een import voegt alleen nieuwe leden toe. Bestaande personeelsnummers worden niet overschreven. Controleer vooraf of bestaande leden zonder personeelsnummer niet ook in het bestand staan.</li>
                <li>Bewerk gegevens als ze veranderen. Archiveer een lid dat uit dienst is; zo blijft de aanvraaggeschiedenis bewaard. Een gearchiveerd lid kan later weer actief worden gemaakt.</li>
                <li>De ledenexport bevat alleen actieve leden.</li>
            </ul>
        </section>

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">6. Gelegenheden en bedragen beheren - alleen superbeheerder</h2>
            <ol class="space-y-2 text-sm text-zinc-700">
                <li>1. Open <strong>Bedragen per gelegenheid</strong>. Voeg eerst een gelegenheid toe als die nog niet bestaat.</li>
                <li>Stel bij een dienstjubileum de diensttijd in maanden in. Aanvragen kan van drie maanden voor tot drie maanden na het jubileum van de ontvanger. Vul daarom ook de datum indiensttreding van het lid in.</li>
                <li>2. Voeg daarna voor die gelegenheid een bedrag toe met de startdatum.</li>
                <li>3. Vul eventueel een einddatum in. Die datum telt niet meer mee; laat het veld leeg als er geen einddatum is.</li>
                <li>4. Verandert een bedrag? Voeg een nieuwe periode met de nieuwe startdatum toe, zodat eerdere aanvragen hun oorspronkelijke bedrag behouden.</li>
            </ol>
            <p class="text-sm text-zinc-700">
                Actieve bedragen verschijnen automatisch op de Lief &amp; Leed-pagina van Zijpalm en zijn beschikbaar bij nieuwe aanvragen.
            </p>
        </section>

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">7. Beheerders toevoegen of verwijderen - alleen superbeheerder</h2>
            <ol class="space-y-2 text-sm text-zinc-700">
                <li>1. Open <strong>Lief & Leed-beheerders</strong> en voeg het werk-e-mailadres toe.</li>
                <li>2. De nieuwe beheerder vraagt zelf een inloglink aan met dat e-mailadres.</li>
                <li>3. Trek gewone beheerrechten in als iemand geen beheerder meer mag zijn.</li>
            </ol>
            <p class="text-sm text-zinc-700">
                Superbeheerderrechten kunnen niet via deze lijst worden aangepast. Vraag hiervoor de applicatiebeheerder.
            </p>
        </section>

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">8. Een betaalbestand maken - alleen superbeheerder</h2>
            <ol class="space-y-2 text-sm text-zinc-700">
                <li>1. Open <strong>Betaaloverzicht</strong> en controleer of alle goedgekeurde aanvragen compleet zijn.</li>
                <li>2. Vul de naam en het IBAN van de betaler in en kies de gewenste uitvoeringsdatum. Sla deze gegevens op.</li>
                <li>3. Download het SEPA XML-bestand en verwerk het in de bankomgeving. De download voert zelf geen betaling uit.</li>
                <li>4. Wacht tot de bank de betaling heeft verwerkt. Klik daarna pas op <strong>Bankbetaling bevestigen</strong>.</li>
            </ol>
            <p class="text-sm text-zinc-700">
                Na bevestiging krijgen de aanvragen de status betaald en worden de opgeslagen bankgegevens en het XML-bestand verwijderd.
                Bevestig dus nooit voordat je de betaling in de bank hebt gecontroleerd.
            </p>
        </section>

        <section class="space-y-2 rounded-lg bg-zinc-50 p-4">
            <h2 class="font-semibold text-zinc-900">Mis je een knop?</h2>
            <p class="text-sm text-zinc-700">
                Gewone beheerders kunnen aanvragen beoordelen en de deelnemerslink aanpassen.
                Leden, gelegenheden, bedragen, beheerders en betalingen zijn alleen beschikbaar voor superbeheerders.
                Vraag een superbeheerder als je extra rechten nodig hebt.
            </p>
        </section>

        <flux:button :href="route('charity.login')" class="w-full">Terug naar Lief &amp; Leed</flux:button>
    </div>
</x-layouts.auth>
