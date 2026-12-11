{{-- This view file shows part of the interface and is kept simple so it is easy to follow. --}}
@use('\App\UserType')
<x-page-wrapper page="Afmelden">

    <x-zijpalm-div color="transparent" :editable="false" :title="$content->title"/>

    <x-zijpalm-div color="light" :editable="false">
        <x-settings.layout :user="auth()->user() !== $user ? $user : null">
            <x-edit-content :id="$content->id" :name="$content->name" :editables="['Titel', 'Tekst']" />
                @if ($user->isType(UserType::Medewerker))
                    {!!$content->textHTML!!}
                @elseif($user->isType(UserType::System))
                    <p>Dit account kan niet worden verwijderd omdat het een systeem account is</p>
                @else
                    {!!$content->textHTML!!}
                @endif
                @if ($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-left text-sm text-red-900" role="alert">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>                
                @endif
        </x-settings.layout>
    </x-zijpalm-div>
    {{-- If the user is not a system user or an Medewerker, they can stop their membership --}}
    @if (!$user->isType(UserType::Medewerker) && !$user->isType(UserType::System))
        <form id="user-edit" method="POST" action="{{$route}}">
            @csrf
            @method('DELETE')
            <x-zijpalm-button type="submit" form="user-edit" center="horizontal" label="Afmelden" onclick="return confirm('Weet u zeker dat u zich wilt uitschrijven voor de personeelsvereniging?\nDeze actie kan niet ongedaan worden gemaakt')" />
        </form>
    @endif
</x-page-wrapper>