<flux:input name="full_name" label="Volledige naam" :value="old('full_name', $member->full_name ?: $member->name)" maxlength="255" required />
<flux:input name="email" label="E-mailadres" type="email" :value="old('email', $member->email)" maxlength="255" />
<flux:input name="dob" label="Geboortedatum" type="date" :value="old('dob', $member->dob?->toDateString())" />
<flux:input name="years_of_service" label="Datum indiensttreding" type="date" :value="old('years_of_service', $member->years_of_service?->toDateString())" />
