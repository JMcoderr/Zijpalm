{{-- This view file shows part of the interface and is kept simple so it is easy to follow. --}}
<x-page-wrapper page="{{$activity->title}}"
                x-data="{
                    signupModal: {{$errors->signupActivity->any() ? 'true' : 'false'}},
                    reminderMailModal: {{$errors->reminderMail->any() ? 'true' : 'false'}},
                    addParticipantModal: {{$errors->addParticipant->any() ? 'true' : 'false'}},
                    editApplicationsModal: {{$errors->editApplications->any() ? 'true' : 'false'}},
                    announcementMailModal: {{$errors->announcementMail->any() ? 'true' : 'false'}}}"
                x-init="$watch('signupModal', v => document.body.classList.toggle('overflow-hidden', v));
                        $watch('reminderMailModal', v => document.body.classList.toggle('overflow-hidden', v));
                        $watch('addParticipantModal', v => document.body.classList.toggle('overflow-hidden', v));
                        $watch('editApplicationsModal', v => document.body.classList.toggle('overflow-hidden', v));
                        $watch('announcementMailModal', v => document.body.classList.toggle('overflow-hidden', v));">
                <x-zijpalm-div title="{{$activity->title}}" color="transparent" :editable="false" class="max-w-full! [&>p]:wrap-anywhere"/>
        {{-- Show buttons if a user is logged in --}}
            @if(auth()->user())

        {{-- Action buttons --}}
            <div class="flex flex-row flex-wrap gap-4 justify-center items-center mt-2 w-full">
                {{-- Sign up button (always left) --}}
                @if(!$activity->isCancelled() && $activity->type !== \App\ActivityType::Weekly && !$activity->userApplied() && $activity->period->registration)
                    <x-zijpalm-button :label="$activity->participants->capacity === 0 ? 'Meld je aan voor de reservelijst' : 'Meld je aan!'" type="action" variant="obvious" x-on:click="signupModal = true"/>
                @endif
                {{-- Unsubscribe button if applicable --}}
                @if(!$activity->isCancelled() && $activity->type !== \App\ActivityType::Weekly && $activity->userApplied() && $activity->period->cancellation)
                    <x-zijpalm-button label="Afmelden" variant="obvious" x-on:click.prevent="$el.nextElementSibling.submit()"/>
                    <form method="POST" action="{{route('application.destroy', $activity->userApplied())}}" class="hidden"> @csrf @method('DELETE')</form>
                @endif

                {{-- Admin buttons --}}
                @if(auth()->user()?->isAdmin())
                    @if($shopProduct)
                        <x-zijpalm-button :href="route('product.activities')" label="Terug naar Shop/Overig" type="redirect" variant="obvious" />
                    @endif
                    @if($activity->end?->isPast() && $activity->hasReport())
                        <x-zijpalm-button :href="route('report.show', $activity->report)" label="Bekijk verslag" variant="obvious"/>
                    @elseif($activity->end?->isPast() && !$activity->hasReport())
                        <x-zijpalm-button :href="route('report.create', $activity)" label="Creëer verslag" variant="obvious"/>
                    @endif
                    <x-zijpalm-button :href="route('activity.edit', $activity)" label="Bewerk activiteit" variant="obvious" type="redirect"/>
                    @if($activity->type === \App\ActivityType::Archived)
                        <form id="activity-restore" method="POST" action="{{route('activity.restore', $activity)}}" onsubmit="return confirm('Weet je zeker dat je deze activiteit terug wilt zetten naar de normale activiteiten?')">
                            @csrf
                            <x-zijpalm-button type="submit" form="activity-restore" label="Terug naar activiteiten" variant="obvious"/>
                        </form>
                    @elseif(!$shopProduct && $activity->type !== \App\ActivityType::Cancelled)
                        <form id="activity-mark-late" method="POST" action="{{route('activity.markLate', $activity)}}" onsubmit="return confirm('Weet je zeker dat je deze activiteit handmatig op Te laat wilt zetten?')">
                            @csrf
                            <x-zijpalm-button type="submit" form="activity-mark-late" label="Te laat zetten" variant="obvious"/>
                        </form>
                    @endif
                    <x-zijpalm-button label="Verstuur aankondiging" type="action" x-on:click="announcementMailModal = true" variant="obvious"/>
                    <x-zijpalm-modal text="Activiteit aankondiging" livewire include="activity-announcement-mail" modal="announcementMailModal" :variables="['activity' => $activity, 'errors' => $errors->announcementMail->all()]"/>
                    <form id="activity-copy" method="POST" action="{{route('activity.copy', $activity)}}" onsubmit="return confirm('Je staat op het punt de activiteit {{$activity->title}} te kopiëren. Doorgaan?')">
                        @csrf
                        <x-zijpalm-button type="submit" form="activity-copy" label="Kopieer activiteit" variant="obvious"/>
                    </form>
                    <form id="activity-destroy" method="POST" action="{{route('activity.destroy', $activity)}}" onsubmit="return confirm('Je staat op het punt de activiteit {{$activity->title}} te annuleren. Alle ingeschreven leden krijgen hun inschrijvingskosten teruggestort.')">
                        @csrf
                        @method('delete')
                        <x-zijpalm-button type="submit" form="activity-destroy" label="Annuleer activiteit" variant="obvious"/>
                    </form>
                    <form id="activity-permanentDelete" method="POST" action="{{route('activity.permanentDelete', $activity)}}" onsubmit="return confirm('Je staat op het punt de activiteit {{$activity->title}} permanent te verwijderen. Betaalde inschrijfgelden worden niet teruggestort. Deze actie kan niet ongedaan worden gemaakt.')">
                        @csrf
                        @method('delete')
                        <x-zijpalm-button type="submit" form="activity-permanentDelete" label="Permanent verwijderen" variant="obvious"/>
                    </form>
                @endif
            </div>

            {{-- To Do: Show when updating applications becomes a thing as well --}}
            {{-- Modal, only shown if not applied --}}
            @if(auth()->user() && !$activity->userApplied())
                <x-zijpalm-modal title="Aanmeldformulier" text="{{$activity->title}}" livewire include="application-form" modal="signupModal" :variables="['activity' => $activity, 'errors' => $errors->signupActivity->all()]"/>
            @endif
        @endif

        {{-- General Activity Info & Participation List (Admin/User) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 w-full items-start">

            {{-- General Activity information and image --}}
            <x-zijpalm-div :editable="false" width="w-full" padding="p-0" class="flex min-w-0 self-stretch overflow-hidden">
                <div class="flex min-w-0 flex-col flex-1">

                    {{-- Activity Image --}}
                    <div data-activity-image class="relative aspect-video w-full shrink-0 overflow-hidden bg-white">
                        <img src="{{$activity->image}}" alt="{{ $activity->title }}" class="absolute inset-0 size-full object-contain object-center">
                    </div>

                    {{-- Activity details --}}
                    <div data-activity-details class="flex shrink-0 flex-col justify-evenly gap-2 bg-zijpalm-600 p-2 lg:flex-row lg:flex-wrap">
                        {{-- Organiser(s) and location --}}
                        <div class="flex flex-col lg:flex-1 self-stretch">
                            {{-- Title --}}
                            <span class="text-xl font-bold">Algemeen</span>

                            <div class="flex justify-evenly items-center flex-wrap bg-[rgba(0,0,0,0.1)] rounded-xl p-1 gap-x-2 flex-1">
                                {{-- Data --}}
                                <div class="flex flex-col">
                                    <span class="text-lg font-bold"> Organisator(en) </span>
                                    <span> {{$activity->organizer}} </span>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-lg font-bold"> Locatie </span>
                                    <span class="text-wrap"> {{$activity->location}} </span>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-lg font-bold"> Gratis organisator plekken </span>
                                    @php
                                        $usedFreeOrganizers = $activity->applications->where('status', App\ApplicationStatus::Active)->filter(function($app) use ($activity) {
                                            return stripos($activity->organizer, $app->user->name) !== false;
                                        })->count();
                                    @endphp
                                    @if($activity->free_organizer_count)
                                        <span>{{ $usedFreeOrganizers }} / {{ $activity->free_organizer_count }}</span>
                                    @else
                                        <span></span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @auth
                            @if($activity->type === \App\ActivityType::Weekly)
                            {{-- Price --}}
                            <div class="flex flex-col self-stretch">
                                <span class="font-bold text-xl">Prijs</span>
                                <div class="flex flex-col flex-wrap bg-[rgba(0,0,0,0.1)] rounded-xl p-4 gap-x-2 flex-1">
                                    {{-- Show 'Gratis' if price is 0, otherwise show the formatted price --}}
                                    <span> {{ $activity->price > 0 ? formatPrice($activity->price) : 'Gratis' }} </span>
                                </div>
                            </div>
                            @else
                            {{-- Participant info --}}
                            <div class="flex flex-col lg:flex-1 self-stretch">
                                {{-- Title --}}
                                <span class="text-xl font-bold">Deelnemers</span>

                                <div class="flex justify-evenly items-center flex-wrap bg-[rgba(0,0,0,0.1)] rounded-xl p-1 gap-x-2 flex-1">
                                    @if($activity->maxParticipants > 0)
                                        {{-- Participant capacity --}}
                                        <div class="flex flex-col">
                                            <span class="font-bold"> Open plekken </span>
                                            <span> {{$activity->participants->capacity}} {{$activity->participants->reserve->isNotEmpty() ? '('.$activity->participants->reserve->count().' reserves)' : ''}}</span>
                                        </div>
                                        @else
                                        {{-- Current participants --}}
                                        <div class="flex flex-col">
                                            <span class="font-bold"> Aantal </span>
                                            <span> {{$activity->participants->all->count()}}</span>
                                        </div>
                                    @endif

                                    @if($activity->maxGuests > 0)
                                        {{-- Maximum guests --}}
                                        <div class="flex flex-col">
                                            <span class="font-bold"> Gastenlimiet </span>
                                            <span> {{$activity->maxGuests}} </span>
                                        </div>
                                    @endif


                                    {{-- Price per participant: show 'Gratis' if price is 0 --}}
                                    <div class="flex flex-col">
                                        <span class="font-bold">Prijs per deelnemer</span>
                                        @if($activity->hasAnyCost())
                                            <span>{{ $activity->price > 0 ? formatPrice($activity->price) : '' }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endif
                        @endauth

                        {{-- Start & End times and dates --}}
                        <div class="flex flex-col lg:flex-1 self-stretch">
                            {{-- Title --}}
                            <span class="text-xl font-bold">Wanneer</span>

                            <div class="flex justify-evenly items-center flex-wrap bg-[rgba(0,0,0,0.1)] rounded-xl p-1 gap-x-2 flex-1">
                                {{-- Start and end dates/times --}}
                                <div class="flex flex-col">
                                    @if($activity->type === App\ActivityType::Weekly)
                                        <span class="text-lg font-bold">Herhaling</span>
                                        <span>{{ ($activity->recurrence_frequency ?? \App\ActivityRecurrence::Week)->label($activity->recurrence_interval ?? 1) }}</span>
                                        @if($nextDate = $activity->nextOccurrence())
                                            <span>Volgende datum: {{ $nextDate->locale('nl')->isoFormat('dddd D MMMM YYYY') }}</span>
                                        @endif
                                    @else
                                        <span class="text-lg font-bold">Datum</span>
                                        <span>
                                            {{$activity->formattedDatesAndTimes->activity->start->date}}
                                            @if($activity->formattedDatesAndTimes->activity->end->date !== $activity->formattedDatesAndTimes->activity->start->date)
                                                t/m {{$activity->formattedDatesAndTimes->activity->end->date}}
                                            @endif
                                        </span>
                                    @endif
                                </div>

                                @if($activity->type != App\ActivityType::Weekly)
                                    {{-- Registration period --}}
                                    <div class="flex flex-col">
                                        <span class="text-lg font-bold">Aanmeldperiode</span>
                                        <span> {{$activity->formattedDatesAndTimes->registration->full}} </span>
                                    </div>
                                    {{-- Cancellation period --}}
                                    <div class="flex flex-col">
                                        @if($activity->cancellationEnd)
                                            <span class="text-lg font-bold">Kosteloos annuleren kan t/m</span>
                                            <span> {{$activity->formattedDatesAndTimes->cancellation->end->date}}</span>
                                        @else
                                            <span class="text-lg font-bold">Annuleren is niet mogelijk.</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </x-zijpalm-div>

            {{-- Registrations for the Activity, Admin Only --}}
            @if(auth()->user()?->isAdmin() && $activity->type !== \App\ActivityType::Weekly)
                @php
                    $registeredParticipantCount = $applications
                        ->where('status', App\ApplicationStatus::Active)
                        ->sum('participants');
                    $pendingParticipantCount = $pending->sum('participants');
                    $reserveParticipantCount = $reserves->sum('participants');
                @endphp
                {{-- Registrations --}}
                <x-zijpalm-div :editable="false" color="light" width="w-full" class="flex min-w-0 flex-col self-stretch max-h-[40rem] md:h-[40rem]">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="min-w-0 flex-1 text-left text-xl font-bold sm:text-2xl">
                            Aanmeldingen ({{ $registeredParticipantCount }}{{$activity->maxParticipants ? '/' . $activity->maxParticipants : ''}}{{ $pendingParticipantCount > 0 ? ', ' . $pendingParticipantCount . ' ' . ($pendingParticipantCount === 1 ? 'afwachting' : 'afwachtingen') . ' van betaling' : '' }}{{ $reserveParticipantCount > 0 ? ', ' . $reserveParticipantCount . ' ' . ($reserveParticipantCount === 1 ? 'reserve' : 'reserves') : '' }})
                        </h2>
                        <div class="flex shrink-0 items-center gap-2">
                        {{-- Admins may add any member by hand, paid or not --}}
                        <flux:tooltip content="Deelnemer toevoegen">
                            <flux:button x-on:click="addParticipantModal = true" variant="primary" class="bg-linear-to-t from-zijpalm-700 to-zijpalm-500 inset-shadow-400 border-none size-8! hover:scale-110 hover:brightness-110 duration-300 rounded-xl! group">
                                <flux:icon name="user-plus" class="text-zinc-100 size-7! stroke-2 group-hover:scale-105 duration-600 p-0.5"/>
                            </flux:button>
                        </flux:tooltip>
                        <flux:tooltip content="Aanmeldingen bewerken">
                            <flux:button x-on:click="editApplicationsModal = true" aria-label="Aanmeldingen bewerken" variant="primary" class="bg-linear-to-t from-zijpalm-700 to-zijpalm-500 inset-shadow-400 border-none size-8! hover:scale-110 hover:brightness-110 duration-300 rounded-xl! group">
                                <flux:icon name="pencil-square" class="text-zinc-100 size-7! stroke-2 group-hover:scale-105 duration-600 p-0.5"/>
                            </flux:button>
                        </flux:tooltip>
                        @if($applications->isNotEmpty())
                            <!-- remindermailModal and button are linked together-->
                            <x-zijpalm-modal text="Herinnering versturen" livewire include="reminder-mail" modal="reminderMailModal" :variables="['activity'=>$activity, 'errors'=>$errors->reminderMail->all()]"></x-zijpalm-modal>
                            <flux:tooltip content="Verstuur herinnering">
                                <flux:button x-on:click="reminderMailModal =  true" variant="primary" class="bg-linear-to-t from-zijpalm-700 to-zijpalm-500 inset-shadow-400 border-none size-8! hover:scale-110 hover:brightness-110 duration-300 rounded-xl! group">
                                    <flux:icon name="mail" class="text-zinc-100 size-7! stroke-2 group-hover:scale-105 duration-600 p-0.5"/>
                                </flux:button>
                            </flux:tooltip>
                            <flux:tooltip content="Download deelnemerslijst">
                                <flux:button :href="route('admin.activities.download', $activity)" variant="primary" class="bg-linear-to-t from-zijpalm-700 to-zijpalm-500 inset-shadow-400 border-none size-8! hover:scale-110 hover:brightness-110 duration-300 rounded-xl! group">
                                    <flux:icon name="arrow-down-tray" class="text-zinc-100 size-7! stroke-2 group-hover:scale-105 duration-600 p-0.5"/>
                                </flux:button>
                            </flux:tooltip>
                        @endif
                        </div>
                    </div>

                    <x-zijpalm-modal title="Aanmeldingen bewerken" text="{{$activity->title}}" modal="editApplicationsModal" width="w-[min(74rem,94vw)] max-w-[94vw]">
                        @if($errors->editApplications->any())
                            <div role="alert" class="bg-red-50 border-l-4 border-red-600 text-red-900 rounded-md p-4 text-left mb-4 text-lg leading-7">
                                <ul class="list-disc ps-5">
                                    @foreach($errors->editApplications->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if($applications->isEmpty())
                            <p class="text-lg text-left">Er zijn nog geen aanmeldingen om te bewerken.</p>
                        @else
                            <form id="edit-applications-form" method="POST" action="{{ route('application.adminUpdateStatuses', $activity) }}" class="flex flex-col gap-6 text-left" x-data="{ search: '' }">
                                @csrf
                                @method('PUT')
                                <p class="text-lg leading-7">Pas gegevens of status aan en voeg eventueel introducees toe. Klik daarna op Opslaan.</p>
                                <div class="rounded-md border-l-4 border-zijpalm-500 bg-zijpalm-50 p-4 text-lg leading-7">
                                    Dit past alleen de deelnemerslijst aan. Er worden geen e-mails verstuurd en betalingen of betaallinks veranderen niet. Reserves schuiven niet automatisch door.
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label for="edit-applications-search" class="text-lg font-bold">Zoek een lid of introducee</label>
                                    <input id="edit-applications-search" type="search" x-model="search" placeholder="Typ een naam of e-mailadres" class="w-full rounded-md border border-zinc-400 bg-white px-4 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                </div>
                                <div class="max-h-[65dvh] overflow-y-auto flex flex-col gap-4 pr-2">
                                    @foreach($applications->values() as $index => $application)
                                        @php
                                            $editStatus = old("applications.{$index}.id") == $application->id
                                                ? old("applications.{$index}.status", $application->status->value)
                                                : $application->status->value;
                                            $searchText = implode(' ', array_filter([
                                                $application->user?->name,
                                                $application->email,
                                                ...$application->guests->flatMap(fn ($guest) => [$guest->name, $guest->email])->all(),
                                            ]));
                                        @endphp
                                        <div class="flex flex-col gap-5 rounded-md border border-zinc-300 border-t-4 border-t-zijpalm-500 bg-white p-5 shadow-sm" data-search="{{ mb_strtolower($searchText) }}" x-show="$el.dataset.search.includes(search.trim().toLowerCase())" x-data="{ newGuests: [] }">
                                            <input type="hidden" name="applications[{{ $index }}][id]" value="{{ $application->id }}">
                                            <input type="hidden" name="applications[{{ $index }}][previous_status]" value="{{ $application->status->value }}">
                                            <div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_18rem] items-end gap-4 border-b border-zinc-200 pb-4">
                                                <div>
                                                    <span class="block text-sm font-bold uppercase text-zinc-600">Lid</span>
                                                    <h3 class="text-2xl font-bold leading-8">{{ $application->user?->name ?? 'Onbekend lid' }}</h3>
                                                    <span class="block text-base text-zinc-700">{{ $application->participants }} {{ $application->participants === 1 ? 'persoon' : 'personen' }} op deze aanmelding</span>
                                                </div>
                                                <div class="flex flex-col gap-2">
                                                    <label for="edit-application-{{ $application->id }}" class="text-lg font-bold">Status</label>
                                                    <select id="edit-application-{{ $application->id }}" name="applications[{{ $index }}][status]" required class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                        <option value="active" @selected($editStatus === 'active')>Aangemeld</option>
                                                        <option value="reserve" @selected($editStatus === 'reserve')>Reserve</option>
                                                        <option value="pending" @selected($editStatus === 'pending')>In afwachting van betaling</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div class="flex flex-col gap-2">
                                                    <label class="text-lg font-semibold" for="edit-application-email-{{ $application->id }}">E-mailadres lid</label>
                                                    <input id="edit-application-email-{{ $application->id }}" type="email" name="applications[{{ $index }}][email]" value="{{ $application->email }}" required class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                </div>
                                                <div class="flex flex-col gap-2">
                                                    <label class="text-lg font-semibold" for="edit-application-phone-{{ $application->id }}">Telefoonnummer lid</label>
                                                    <input id="edit-application-phone-{{ $application->id }}" type="tel" name="applications[{{ $index }}][phone]" value="{{ $application->phone }}" class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                </div>
                                                <div class="flex flex-col gap-2 md:col-span-2">
                                                    <label class="text-lg font-semibold" for="edit-application-comment-{{ $application->id }}">Opmerking</label>
                                                    <input id="edit-application-comment-{{ $application->id }}" type="text" name="applications[{{ $index }}][comment]" value="{{ $application->comment }}" maxlength="500" class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                </div>
                                            </div>

                                            <div class="flex flex-col gap-4 border-t border-zinc-200 pt-4">
                                                <div>
                                                    <h4 class="text-xl font-bold">Introducees ({{ $application->guests->count() + count(old("applications.{$index}.new_guests", [])) }})</h4>
                                                    <p class="text-base text-zinc-700">Vul de naam in. Contactgegevens zijn optioneel.</p>
                                                </div>
                                            @foreach($application->guests as $guestIndex => $guest)
                                                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 border-b border-zinc-200 pb-4 last:border-0 last:pb-0">
                                                    <input type="hidden" name="applications[{{ $index }}][guests][{{ $guestIndex }}][id]" value="{{ $guest->id }}">
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-lg font-semibold" for="guest-first-name-{{ $guest->id }}">Voornaam</label>
                                                        <input id="guest-first-name-{{ $guest->id }}" type="text" name="applications[{{ $index }}][guests][{{ $guestIndex }}][firstName]" value="{{ $guest->firstName }}" required class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                    </div>
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-lg font-semibold" for="guest-last-name-{{ $guest->id }}">Achternaam</label>
                                                        <input id="guest-last-name-{{ $guest->id }}" type="text" name="applications[{{ $index }}][guests][{{ $guestIndex }}][lastName]" value="{{ $guest->lastName }}" required class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                    </div>
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-lg font-semibold" for="guest-email-{{ $guest->id }}">E-mailadres</label>
                                                        <input id="guest-email-{{ $guest->id }}" type="email" name="applications[{{ $index }}][guests][{{ $guestIndex }}][email]" value="{{ $guest->email }}" class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                    </div>
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-lg font-semibold" for="guest-phone-{{ $guest->id }}">Telefoonnummer</label>
                                                        <input id="guest-phone-{{ $guest->id }}" type="tel" name="applications[{{ $index }}][guests][{{ $guestIndex }}][phone]" value="{{ $guest->phone }}" class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                    </div>
                                                    <label class="flex min-h-12 items-center gap-3 text-lg sm:col-span-2 xl:col-span-4">
                                                        <input type="checkbox" name="applications[{{ $index }}][guests][{{ $guestIndex }}][adult]" value="1" @checked($guest->adult) class="size-5 accent-zijpalm-600">
                                                        Volwassen introducee
                                                    </label>
                                                </div>
                                            @endforeach
                                            @if($application->guests->isEmpty())
                                                <p class="text-base text-zinc-700">Er zijn nog geen introducees toegevoegd.</p>
                                            @endif

                                            <template x-for="(guest, guestIndex) in newGuests" :key="guest.key">
                                                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 border-b border-zinc-200 pb-4">
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-lg font-semibold">Voornaam</label>
                                                        <input type="text" x-bind:name="'applications[{{ $index }}][new_guests][' + guestIndex + '][firstName]'" required class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                    </div>
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-lg font-semibold">Achternaam</label>
                                                        <input type="text" x-bind:name="'applications[{{ $index }}][new_guests][' + guestIndex + '][lastName]'" required class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                    </div>
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-lg font-semibold">E-mailadres</label>
                                                        <input type="email" x-bind:name="'applications[{{ $index }}][new_guests][' + guestIndex + '][email]'" class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                    </div>
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-lg font-semibold">Telefoonnummer</label>
                                                        <input type="tel" x-bind:name="'applications[{{ $index }}][new_guests][' + guestIndex + '][phone]'" class="w-full rounded-md border border-zinc-400 bg-white px-3 h-12 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                    </div>
                                                    <label class="flex min-h-12 items-center gap-3 text-lg sm:col-span-2 xl:col-span-4">
                                                        <input type="checkbox" x-bind:name="'applications[{{ $index }}][new_guests][' + guestIndex + '][adult]'" value="1" class="size-5 accent-zijpalm-600">
                                                        Volwassen introducee
                                                    </label>
                                                    <div class="xl:col-span-4">
                                                    <button type="button" x-on:click="newGuests.splice(guestIndex, 1)" class="text-left text-sm text-red-700 underline">Verwijder dit invoerveld</button>
                                                    </div>
                                                </div>
                                            </template>
                                            <button type="button" x-on:click="newGuests.push({ key: Date.now() + Math.random() })" class="inline-flex min-h-12 self-start items-center gap-2 rounded-md border-2 border-zijpalm-600 bg-white px-4 py-2 text-lg font-bold text-zijpalm-800 hover:bg-zijpalm-50 focus:outline-0 focus:ring-2 focus:ring-zijpalm-500">
                                                <flux:icon name="user-plus" class="size-5"/>
                                                Introducee toevoegen
                                            </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="sticky bottom-0 -mx-1 flex justify-end border-t border-zinc-200 bg-white/95 px-1 pt-4 backdrop-blur">
                                    <x-zijpalm-button type="submit" form="edit-applications-form" label="Wijzigingen opslaan" variant="obvious" center="horizontal" class="min-h-12 text-lg"/>
                                </div>
                            </form>
                        @endif
                    </x-zijpalm-modal>

                    {{-- Form to put a member on the participant list without a payment --}}
                    <x-zijpalm-modal title="Deelnemer toevoegen" text="{{$activity->title}}" modal="addParticipantModal">
                        @if($errors->addParticipant->any())
                            <div class="bg-red-100 border border-red-400 text-red-700 rounded-md p-3 text-left mb-3">
                                <p class="font-bold">Er ging iets mis:</p>
                                <ul class="list-disc ps-5">
                                    @foreach($errors->addParticipant->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if($assignableUsers->isEmpty())
                            <p class="text-lg text-left">Alle leden staan al op de deelnemerslijst.</p>
                        @else
                            @php
                                // Small list for the search box, the search value is prepared here so the page stays simple.
                                $memberOptions = $assignableUsers->map(fn ($member) => [
                                    'id' => $member->id,
                                    'name' => $member->name,
                                    'email' => $member->email,
                                    'search' => mb_strtolower($member->name),
                                ])->values();
                            @endphp

                            <form id="add-participant-form" method="POST" action="{{ route('application.adminStore', $activity) }}" class="flex flex-col gap-6 text-left text-lg"
                                  x-data="{
                                      query: '',
                                      chosen: null,
                                      listOpen: false,
                                      members: {{ \Illuminate\Support\Js::from($memberOptions) }},
                                      results() {
                                          const needle = this.query.trim().toLowerCase();
                                          if (needle === '') return this.members;
                                          return this.members.filter(member => member.search.includes(needle));
                                      }
                                  }">
                                @csrf
                                <input type="hidden" name="user_id" :value="chosen ? chosen.id : ''">

                                {{-- Step 1: pick the member --}}
                                <div class="flex flex-col gap-2">
                                    <p class="text-2xl font-bold">Stap 1 &ndash; Kies een lid</p>
                                    <label class="font-bold" for="add-participant-search">Typ (een deel van) de naam</label>
                                    <input id="add-participant-search" type="text" x-model="query" x-on:input="listOpen = true" autocomplete="off" placeholder="Bijvoorbeeld: Jan" class="bg-zinc-100 rounded-md shadow-sm px-3 h-11 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-400">

                                    {{-- The list starts closed so the form stays short --}}
                                    <button type="button" x-on:click="listOpen = !listOpen"
                                            class="flex items-center justify-between gap-2 bg-zinc-200 rounded-md px-3 h-11 border border-zinc-400 cursor-pointer hover:bg-zijpalm-100">
                                        <span class="font-bold" x-text="listOpen ? 'Verberg de ledenlijst' : 'Toon de ledenlijst (' + results().length + ')'"></span>
                                        <flux:icon name="chevron-down" x-show="!listOpen"/>
                                        <flux:icon name="chevron-up" x-show="listOpen" x-cloak/>
                                    </button>

                                    <div x-show="listOpen" x-cloak class="max-h-64 overflow-y-auto flex flex-col gap-1 bg-zinc-100 rounded-md p-2 border border-zinc-300">
                                        <template x-for="member in results()" :key="member.id">
                                            <button type="button" x-on:click="chosen = member; listOpen = false"
                                                    class="text-left px-3 py-2 rounded-md cursor-pointer hover:bg-zijpalm-100 border border-transparent"
                                                    :class="chosen && chosen.id === member.id ? 'bg-zijpalm-200 border-zijpalm-500 font-bold' : ''">
                                                <span class="block text-lg" x-text="member.name"></span>
                                                <span class="block text-sm opacity-60" x-text="member.email"></span>
                                            </button>
                                        </template>
                                        <p x-show="results().length === 0" class="px-3 py-2 opacity-70">Geen lid gevonden met deze naam.</p>
                                    </div>

                                    <div class="rounded-md px-3 py-2 border" :class="chosen ? 'bg-emerald-50 border-emerald-400' : 'bg-zinc-100 border-zinc-300'">
                                        <span x-show="!chosen">Er is nog geen lid gekozen. Typ een naam of open de ledenlijst en klik op een naam.</span>
                                        <span x-show="chosen" x-cloak>Gekozen lid: <strong x-text="chosen ? chosen.name : ''"></strong></span>
                                    </div>
                                </div>

                                {{-- Step 2: how many people --}}
                                <div class="flex flex-col gap-2">
                                    <p class="text-2xl font-bold">Stap 2 &ndash; Met hoeveel personen komt dit lid?</p>
                                    <p class="text-base opacity-70">Tel het lid zelf mee. Komt het lid alleen? Vul dan 1 in.</p>
                                    <input id="add-participant-count" type="number" name="participants" min="1" max="50" step="1" value="{{ old('participants', 1) }}" required class="bg-zinc-100 rounded-md shadow-sm px-3 h-11 w-28 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-400">
                                </div>

                                {{-- Step 3: status in plain words --}}
                                <div class="flex flex-col gap-2">
                                    <p class="text-2xl font-bold">Stap 3 &ndash; Hoe zet je dit lid op de lijst?</p>
                                    @php
                                        $statusChoices = [
                                            'active' => ['Gewoon op de deelnemerslijst', 'Het lid doet mee. Er hoeft niets (meer) betaald te worden.'],
                                            'pending' => ['Op de lijst, maar moet nog betalen', 'Het lid doet mee, maar de betaling is nog niet binnen.'],
                                            'reserve' => ['Op de reservelijst', 'Het lid doet alleen mee als er een plek vrijkomt.'],
                                        ];
                                        $chosenStatus = old('status', 'active');
                                    @endphp
                                    @foreach($statusChoices as $value => $choice)
                                        <label class="flex items-start gap-3 bg-zinc-100 rounded-md p-3 border border-zinc-300 cursor-pointer hover:bg-zijpalm-100">
                                            <input type="radio" name="status" value="{{ $value }}" class="mt-1 size-5" @checked($chosenStatus === $value) required>
                                            <span>
                                                <span class="block font-bold">{{ $choice[0] }}</span>
                                                <span class="block text-base opacity-70">{{ $choice[1] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>

                                {{-- Optional note --}}
                                <div class="flex flex-col gap-2">
                                    <label class="text-2xl font-bold" for="add-participant-comment">Opmerking</label>
                                    <p class="text-base opacity-70">Dit veld mag leeg blijven.</p>
                                    <input id="add-participant-comment" type="text" name="comment" maxlength="500" value="{{ old('comment') }}" placeholder="Bijvoorbeeld: contant betaald op kantoor" class="bg-zinc-100 rounded-md shadow-sm px-3 h-11 text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-400">
                                </div>

                                <x-zijpalm-button type="submit" form="add-participant-form" label="Lid toevoegen" variant="obvious" center="horizontal"
                                                  x-bind:disabled="!chosen" x-bind:class="!chosen ? 'opacity-50 pointer-events-none' : ''"/>
                            </form>
                        @endif
                    </x-zijpalm-modal>

                    @if($applications->isEmpty() && $cancelled->isEmpty())
                        <div class="opacity-50"> Er zijn nog geen aanmeldingen voor deze activiteit </div>
                    @else
                        {{-- List of registered users --}}
                        <div name="List" class="flex min-w-0 flex-col gap-y-1 overflow-auto px-2">

                            {{-- List header --}}
                            <div class="flex font-bold">
                                <span class="flex-1">Aangemeld / betaald</span>
                                <span class="flex-1">Naam</span>
                                <span class="flex-1">Telefoon</span>
                                <span class="flex-1 hidden md:flex">Mail</span>
                                <span class="w-8 shrink-0"></span>
                            </div>

                            <flux:separator/>

                            {{-- List items --}}
                            @foreach($applications as $application)
                                @php
                                    $latestPaidPayment = $application->payments
                                        ->where('status', App\PaymentStatus::paid)
                                        ->sortByDesc('paidAt')
                                        ->first();
                                    $latestPendingPayment = $application->payments
                                        ->whereIn('status', [App\PaymentStatus::open, App\PaymentStatus::pending, App\PaymentStatus::authorized])
                                        ->sortByDesc('created_at')
                                        ->first();
                                @endphp
                                {{-- If there are reserves, add a header before the first of them --}}
                                @if($reserves->isNotEmpty() && $reserves->first() == $application)
                                    <flux:separator/>
                                    <div class="flex font-bold self-center">Reserves ({{ $reserveParticipantCount }})</div>
                                @elseif($pending->isNotEmpty() && $pending->first() == $application)
                                    <flux:separator/>
                                    <div class="flex font-bold self-center">In afwachting van betaling</div>
                                @endif
                                <div class="bg-[rgba(0,0,0,0.05)] p-1 rounded-xl flex flex-col gap-y-1 {{$reserves->contains($application) ? 'opacity-50' : ''}} {{$pending->contains($application) ? 'opacity-75' : ''}}">
                                    <div class="flex items-center gap-x-1">
                                        <div class="flex flex-1 min-w-0 px-2 gap-x-2 rounded-full overflow-clip bg-linear-to-t from-zijpalm-500 to-zijpalm-300 inset-shadow-zijpalm-200 text-zinc-100">
                                            <span class="flex flex-1 min-w-0 flex-col justify-center truncate" title="Aangemeld {{ $application->created_at?->format('d/m/Y H:i') }}">
                                                <time datetime="{{ $application->created_at?->toIso8601String() }}" class="truncate">{{ $application->created_at?->format('d/m/Y H:i') }}</time>
                                                @if($latestPaidPayment?->paidAt)
                                                    <time datetime="{{ $latestPaidPayment->paidAt->toIso8601String() }}" class="truncate text-[10px]">Betaald {{ $latestPaidPayment->paidAt->format('d/m/Y H:i') }}</time>
                                                @endif
                                                @if($latestPendingPayment)
                                                    <time datetime="{{ $latestPendingPayment->created_at?->toIso8601String() }}" class="truncate text-[10px]">Betaalverzoek {{ $latestPendingPayment->created_at?->format('d/m/Y H:i') }}</time>
                                                @endif
                                            </span>
                                            <span class="flex-1 truncate">{{$application->user?->name ?? 'Onbekend lid'}}</span>
                                            <span class="flex-1 truncate">{{formatPhoneNumber($application->phone)}}</span>
                                            <span class="flex-1 hidden md:flex truncate">{{$application->email}}</span>
                                        </div>
                                        <form method="POST" action="{{route('application.destroy', $application)}}" class="shrink-0"
                                              onsubmit="return confirm('Weet je zeker dat je {{ $application->user?->name ?? 'deze deelnemer' }} van de deelnemerslijst wilt halen? Een eventuele betaling wordt teruggestort.')">
                                            @csrf
                                            @method('DELETE')
                                            <flux:tooltip content="Verwijder van deelnemerslijst">
                                                <flux:button type="submit" variant="primary" icon="trash" square="true" class="cursor-pointer bg-linear-to-t from-zijpalm-700 to-zijpalm-500 border-none size-6!"/>
                                            </flux:tooltip>
                                        </form>
                                    </div>
                                    @if($application->shop_unit_price !== null && $application->participants > 1)
                                        <p class="px-2 text-sm">{{ $application->participants }} deelnemers; extra namen niet opgegeven.</p>
                                    @endif
                                    @foreach($application->guests as $guest)
                                        <div class="flex items-center gap-x-1">
                                            <div class="flex flex-1 min-w-0 px-2 gap-x-2 rounded-full overflow-clip bg-linear-to-t from-zinc-300 to-zinc-200 inset-shadow-zinc-50 border-b border-[rgba(0,0,0,0.15)]">
                                                <span class="flex-1 truncate">{{ $application->created_at?->format('d/m/Y') }}</span>
                                                <span class="flex-1 truncate">{{$guest->name}}</span>
                                                <span class="flex-1 truncate">{{formatPhoneNumber($guest->phone)}}</span>
                                                <span class="flex-1 hidden md:flex truncate">{{$guest->email}}</span>
                                            </div>
                                            <span class="w-6 shrink-0"></span>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                            @if($cancelled->isNotEmpty())
                                <flux:separator/>
                                <div class="flex font-bold self-center">Afmeldingen ({{ $cancelled->sum('participants') }})</div>
                                @foreach($cancelled as $application)
                                    @php
                                        $latestPaidPayment = $application->payments
                                            ->where('status', App\PaymentStatus::paid)
                                            ->sortByDesc('paidAt')
                                            ->first();
                                    @endphp
                                    <div class="bg-[rgba(0,0,0,0.05)] p-1 rounded-xl flex flex-col gap-y-1 opacity-60">
                                        <div class="flex items-center gap-x-1">
                                            <div class="flex flex-1 min-w-0 px-2 gap-x-2 rounded-full overflow-clip bg-linear-to-t from-zijpalm-500 to-zijpalm-300 inset-shadow-zijpalm-200 text-zinc-100">
                                                <span class="flex flex-1 min-w-0 flex-col justify-center truncate" title="Aangemeld {{ $application->created_at?->format('d/m/Y H:i') }}; afgemeld {{ $application->updated_at?->format('d/m/Y H:i') }}">
                                                    <time datetime="{{ $application->created_at?->toIso8601String() }}" class="truncate">{{ $application->created_at?->format('d/m/Y H:i') }}</time>
                                                    <span class="truncate text-[10px]">Afgemeld {{ $application->updated_at?->format('d/m/Y H:i') }}</span>
                                                    @if($latestPaidPayment?->paidAt)
                                                        <time datetime="{{ $latestPaidPayment->paidAt->toIso8601String() }}" class="truncate text-[10px]">Betaald {{ $latestPaidPayment->paidAt->format('d/m/Y H:i') }}</time>
                                                    @endif
                                                </span>
                                                <span class="flex-1 truncate">{{ $application->user?->name ?? 'Onbekend lid' }}</span>
                                                <span class="flex-1 truncate">{{ formatPhoneNumber($application->phone) }}</span>
                                                <span class="hidden min-w-0 flex-1 truncate md:flex">{{ $application->email }}</span>
                                            </div>
                                            <span class="w-6 shrink-0"></span>
                                        </div>
                                        @if($application->guests->isNotEmpty())
                                            @foreach($application->guests as $guest)
                                                <div class="flex items-center gap-x-1">
                                                    <div class="flex flex-1 min-w-0 px-2 gap-x-2 rounded-full overflow-clip bg-linear-to-t from-zinc-300 to-zinc-200 inset-shadow-zinc-50 border-b border-[rgba(0,0,0,0.15)]">
                                                        <span class="flex-1 truncate">{{ $application->created_at?->format('d/m/Y') }}</span>
                                                        <span class="flex-1 truncate">{{ $guest->name }}</span>
                                                        <span class="flex-1 truncate">{{ formatPhoneNumber($guest->phone) }}</span>
                                                        <span class="flex-1 hidden md:flex truncate">{{ $guest->email }}</span>
                                                    </div>
                                                    <span class="w-6 shrink-0"></span>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @endif
                </x-zijpalm-div>
            @elseif(!auth()->user()?->isAdmin() && auth()->user()?->can('viewParticipants', $activity))
                @php
                    $participantCount = $participantApplications->where('status', App\ApplicationStatus::Active)->sum('participants');
                    $participantReserveCount = $participantApplications->where('status', App\ApplicationStatus::Reserve)->sum('participants');
                @endphp
                <x-zijpalm-div :editable="false" color="light" width="w-full" class="flex min-w-0 flex-col self-stretch max-h-[40rem] md:h-[40rem]" data-participant-list>
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="min-w-0 flex-1 text-left text-xl font-bold sm:text-2xl">
                            Aanmeldingen ({{ $participantCount }}{{$activity->maxParticipants ? '/' . $activity->maxParticipants : ''}}{{ $participantReserveCount > 0 ? ', ' . $participantReserveCount . ' ' . ($participantReserveCount === 1 ? 'reserve' : 'reserves') : '' }})
                        </h2>
                        <flux:tooltip content="Download deelnemerslijst">
                            <flux:button :href="route('activity.participants.download', $activity)" aria-label="Download deelnemerslijst" variant="primary" class="bg-linear-to-t from-zijpalm-700 to-zijpalm-500 inset-shadow-400 border-none size-8! hover:scale-110 hover:brightness-110 duration-300 rounded-xl! group">
                                <flux:icon name="arrow-down-tray" class="text-zinc-100 size-7! stroke-2 group-hover:scale-105 duration-600 p-0.5"/>
                            </flux:button>
                        </flux:tooltip>
                    </div>
                    @if($participantApplications->isEmpty())
                        <div class="opacity-50">Er zijn nog geen aanmeldingen voor deze activiteit</div>
                    @else
                        <div name="List" class="flex min-w-0 flex-col gap-y-1 overflow-auto px-2">
                            <div class="flex font-bold">
                                <span class="flex-1">Datum</span>
                                <span class="flex-1">Naam</span>
                                <span class="flex-1">Telefoon</span>
                                <span class="flex-1 hidden md:flex">Mail</span>
                            </div>
                            <flux:separator/>
                            @foreach([App\ApplicationStatus::Active, App\ApplicationStatus::Reserve] as $groupStatus)
                                @if($groupStatus === App\ApplicationStatus::Reserve && $participantReserveCount > 0)
                                    <flux:separator/>
                                    <div class="flex font-bold self-center">Reserves ({{ $participantReserveCount }})</div>
                                @endif
                                @foreach($participantApplications->where('status', $groupStatus) as $participantApplication)
                                    <div @class(['bg-[rgba(0,0,0,0.05)] p-1 rounded-xl flex flex-col gap-y-1', 'opacity-50' => $groupStatus === App\ApplicationStatus::Reserve])>
                                        <div class="flex min-w-0 px-2 gap-x-2 rounded-full overflow-clip bg-linear-to-t from-zijpalm-500 to-zijpalm-300 inset-shadow-zijpalm-200 text-zinc-100">
                                            <span class="flex-1 truncate">{{ $participantApplication->created_at?->format('d/m/Y') }}</span>
                                            <span class="flex-1 truncate" title="{{ $participantApplication->user?->name }}">{{ $participantApplication->user?->name ?? 'Onbekend lid' }}</span>
                                            <span class="flex-1 truncate">{{ formatPhoneNumber($participantApplication->phone ?: $participantApplication->user?->phone) }}</span>
                                            <span class="flex-1 hidden md:flex truncate" title="{{ $participantApplication->email }}">{{ $participantApplication->email ?: $participantApplication->user?->email }}</span>
                                        </div>
                                        @if($participantApplication->participants > $participantApplication->guests->count() + 1)
                                            <p class="px-2 text-sm">{{ $participantApplication->participants }} deelnemers; extra namen niet opgegeven.</p>
                                        @endif
                                        @foreach($participantApplication->guests as $participantGuest)
                                            <div class="flex min-w-0 px-2 gap-x-2 rounded-full overflow-clip bg-linear-to-t from-zinc-300 to-zinc-200 inset-shadow-zinc-50 border-b border-[rgba(0,0,0,0.15)]">
                                                <span class="flex-1 truncate">{{ $participantApplication->created_at?->format('d/m/Y') }}</span>
                                                <span class="flex-1 truncate" title="{{ $participantGuest->name }}">{{ $participantGuest->name }}</span>
                                                <span class="flex-1 truncate">{{ formatPhoneNumber($participantGuest->phone) }}</span>
                                                <span class="flex-1 hidden md:flex truncate" title="{{ $participantGuest->email }}">{{ $participantGuest->email }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    @endif
                </x-zijpalm-div>
            @endif
        </div>

            {{-- Activity Description + Cost overview (admin) --}}
            @if(auth()->user()?->isAdmin())
                @php
                    $activeApplications = $applications->where('status', App\ApplicationStatus::Active)->values();
                    $freeOrganizerApplications = $activeApplications->filter(fn ($application) => $application->isFreeOrganizerApplication());
                    $confirmedParticipants = $activeApplications->sum('participants');
                    $freeOrganizerCount = $freeOrganizerApplications->count();
                    $paidParticipants = $activeApplications->sum(fn ($application) => $application->isFreeOrganizerApplication() ? max(0, $application->participants - 1) : $application->participants);
                    $pendingParticipants = $pending->sum('participants');
                    $reserveParticipants = $reserves->sum('participants');
                    $baseRevenue = $activeApplications->sum(fn ($application) => $application->calculateBaseCost());
                    $extrasRevenue = $activeApplications->sum(fn ($application) => $application->calculateExtrasCost());
                    $totalDue = $activeApplications->sum(fn ($application) => $application->calculateTotalCost());
                    $totalPaid = $applications->sum(fn ($application) => $application->calculateTotalPaid());
                    $manualFinanceEntries = collect($activity->manual_income_entries ?? [])->filter(function ($entry) {
                        $description = trim((string) ($entry['description'] ?? ''));
                        $hasDescription = $description !== '';
                        $hasUnitPrice = array_key_exists('unit_price', $entry) && $entry['unit_price'] !== null && $entry['unit_price'] !== '';

                        return $hasDescription && $hasUnitPrice;
                    })->values();
                    $hasManualFinance = $manualFinanceEntries->isNotEmpty();
                    $manualFinanceTotal = $manualFinanceEntries->sum(fn ($entry) => (float) ($entry['total'] ?? 0));
                @endphp

                <div class="flex flex-col lg:flex-row gap-5 w-full">
                    <x-zijpalm-div title="Beschrijving" :editable="false" width="w-full lg:w-2/3" class="">
                        <div @class(['bg-[rgba(0,0,0,0.15)] rounded-md p-2 text-left', 'activity-description flex flex-col space-y-3 whitespace-pre-line' => !$shopProduct])>
                            @if($shopProduct)
                                <x-shop-description :product="$shopProduct" />
                            @else
                                {!!$activity->descriptionHTML!!}
                            @endif
                        </div>
                    </x-zijpalm-div>

                    <x-zijpalm-div title="Kostenoverzicht" :editable="false" width="w-full lg:w-1/3" class="">
                        <div class="bg-[rgba(0,0,0,0.15)] rounded-md overflow-x-auto p-0 text-left">
                            <table class="w-full text-sm">
                                <thead class="bg-[rgba(0,0,0,0.2)] border-b border-[rgba(0,0,0,0.3)]">
                                    <tr>
                                        <th class="text-left font-semibold p-2">Omschrijving</th>
                                        <th class="text-right font-semibold p-2">Aantal</th>
                                        <th class="text-right font-semibold p-2">Per stuk</th>
                                        <th class="text-right font-semibold p-2">Totaal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[rgba(0,0,0,0.15)]">
                                    @if($hasManualFinance)
                                        @foreach($manualFinanceEntries as $entry)
                                            <tr class="hover:bg-[rgba(0,0,0,0.05)]">
                                                <td class="p-2 font-semibold">{{ ($entry['description'] ?? '') !== '' ? $entry['description'] : 'Zonder omschrijving' }}</td>
                                                <td class="p-2 text-right">{{ $entry['quantity'] ?? '-' }}</td>
                                                <td class="p-2 text-right">
                                                    @if(isset($entry['quantity']))
                                                        €{{ number_format((float) $entry['unit_price'], 2, ',', '.') }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="p-2 text-right font-bold">{{ formatPrice((float) ($entry['total'] ?? 0)) }}</td>
                                            </tr>
                                        @endforeach
                                        <tr class="bg-[rgba(0,0,0,0.06)] font-semibold border-t-2 border-[rgba(255,255,255,0.7)]">
                                            <td colspan="3" class="p-2 text-right">Totaal:</td>
                                            <td class="p-2 text-right font-bold">{{ formatPrice((float) $manualFinanceTotal) }}</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </x-zijpalm-div>
                </div>

                <x-zijpalm-div title="Wie heeft wat betaald?" :editable="false" width="w-full" class="mt-5">
                    <div class="bg-[rgba(0,0,0,0.15)] rounded-md overflow-x-auto p-0 text-left">
                        <table class="w-full text-sm">
                            <thead class="bg-[rgba(0,0,0,0.2)] border-b border-[rgba(0,0,0,0.3)]">
                                <tr>
                                    <th class="text-left font-semibold p-2">Naam</th>
                                    <th class="text-left font-semibold p-2">Status</th>
                                    <th class="text-right font-semibold p-2">Basis</th>
                                    <th class="text-right font-semibold p-2">Extra's</th>
                                    <th class="text-right font-semibold p-2">Totaal</th>
                                    <th class="text-right font-semibold p-2">Betaald</th>
                                    <th class="text-right font-semibold p-2">Actie</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[rgba(0,0,0,0.15)]">
                                @foreach($applications as $application)
                                    @php
                                        $baseCost = $application->calculateBaseCost();
                                        $extraCost = $application->calculateExtrasCost();
                                        $totalCost = $application->calculateTotalCost();
                                        $paidAmount = $application->calculateTotalPaid();
                                        $statusLabel = match($application->status->value) {
                                            'active' => 'Actief',
                                            'pending' => 'In afwachting betaling',
                                            'reserve' => 'Reserve',
                                            default => 'Geannuleerd',
                                        };
                                    @endphp
                                    <tr class="align-top hover:bg-[rgba(0,0,0,0.05)] {{ $application->status === App\ApplicationStatus::Reserve ? 'opacity-60' : '' }} {{ $application->status === App\ApplicationStatus::Pending ? 'opacity-80' : '' }}">
                                        <td class="p-2">
                                            <div class="font-semibold">{{ $application->user?->name ?? 'Onbekend lid' }}</div>
                                            @if($application->guests->isNotEmpty())
                                                <div class="text-xs opacity-70">Gasten: {{ $application->guests->pluck('name')->join(', ') }}</div>
                                            @endif
                                            @if($application->isFreeOrganizerApplication())
                                                <div class="text-xs font-semibold text-emerald-600">Gratis organisator</div>
                                            @endif
                                        </td>
                                        <td class="p-2">{{ $statusLabel }}</td>
                                        <td class="p-2 text-right">{{ formatPrice($baseCost) }}</td>
                                        <td class="p-2 text-right">
                                            <div>{{ formatPrice($extraCost) }}</div>
                                            @if($application->answers->filter(fn ($answer) => getAnswerPrice($answer) > 0)->isNotEmpty())
                                                <details class="mt-1 text-xs text-left">
                                                    <summary class="cursor-pointer select-none opacity-70">Bekijk extra's</summary>
                                                    <ul class="mt-1 space-y-1">
                                                        @foreach($application->answers as $answer)
                                                            @php($answerPrice = getAnswerPrice($answer))
                                                            @if($answerPrice > 0)
                                                                <li class="flex justify-between gap-3">
                                                                    <span>{{ $answer->question->query }}</span>
                                                                    <span>{{ formatPrice($answerPrice) }}</span>
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                </details>
                                            @endif
                                        </td>
                                        <td class="p-2 text-right font-semibold">{{ formatPrice($totalCost) }}</td>
                                        <td class="p-2 text-right font-semibold">{{ formatPrice($paidAmount) }}</td>
                                        <td class="p-2 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($application->status === App\ApplicationStatus::Pending)
                                                    <form id="mark-paid-{{ $application->id }}" method="POST" action="{{ route('application.update', $application) }}" class="inline">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="status" value="active">
                                                    </form>
                                                    <x-zijpalm-button form="mark-paid-{{ $application->id }}" type="submit" label="Zet op betaald" variant="default" />
                                                @endif
                                                {{-- Removing works for everyone, paid or not --}}
                                                <form method="POST" action="{{ route('application.destroy', $application) }}"
                                                      onsubmit="return confirm('Weet je zeker dat je {{ $application->user?->name ?? 'deze deelnemer' }} van de deelnemerslijst wilt halen? Een eventuele betaling wordt teruggestort.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <flux:tooltip content="Verwijder van deelnemerslijst">
                                                        <flux:button type="submit" variant="primary" icon="trash" square="true" class="cursor-pointer bg-linear-to-t from-zijpalm-700 to-zijpalm-500 border-none"/>
                                                    </flux:tooltip>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-zijpalm-div>
            @else
                {{-- Activity Description --}}
                <x-zijpalm-div title="Beschrijving" :editable="false" width="w-full" class="">
                    <div @class(['bg-[rgba(0,0,0,0.15)] rounded-md p-2 text-left', 'activity-description flex flex-col space-y-3 whitespace-pre-line' => !$shopProduct])>
                        @if($shopProduct)
                            <x-shop-description :product="$shopProduct" />
                        @else
                            {!!$activity->descriptionHTML!!}
                        @endif
                    </div>
                </x-zijpalm-div>
            @endif
</x-page-wrapper>
