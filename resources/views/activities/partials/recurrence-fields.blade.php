<div id="recurrence-fields" @class(['col-span-2 grid grid-cols-2', 'hidden' => ! $isRecurring])>
    <x-input-field type="number" label="Herhaal elke" id="recurrence_interval" min="1" max="99"
        :value="$activity?->recurrence_interval ?? 1" :required="$isRecurring" />
    <x-input-field type="select" label="Eenheid" id="recurrence_frequency" optionValuePair
        :options="[
            ['id' => 'day', 'option' => 'dag(en)'],
            ['id' => 'week', 'option' => 'week/weken'],
            ['id' => 'month', 'option' => 'maand(en)'],
            ['id' => 'year', 'option' => 'jaar'],
        ]"
        :selected="old('recurrence_frequency', $activity?->recurrence_frequency?->value ?? 'week')"
        :required="$isRecurring" />
    <p class="col-span-2 px-2 text-sm">De startdatum is de eerste datum in de reeks. De website toont steeds de volgende datum, zonder aparte inschrijvingen te openen.</p>
</div>
