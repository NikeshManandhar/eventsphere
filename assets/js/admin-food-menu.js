document.addEventListener('DOMContentLoaded', () => {
    const venueSelect = document.getElementById('food-venue');
    const eventSelect = document.getElementById('food-event');
    const eventHelp = document.getElementById('event-help');
    const venueIdInput = document.getElementById('food-venue-id');
    const filterVenue = document.getElementById('filter-venue');
    const filterEvent = document.getElementById('filter-event');

    const formatDate = (value) => {
        if (!value) return '';
        const parts = value.split('-');
        if (parts.length !== 3) return value;
        return `${parts[2]} ${new Date(value).toLocaleString('en-US', { month: 'short' })} ${parts[0]}`;
    };

    async function loadEvents(venue, target, selectedId = '') {
        if (!target) return;
        target.innerHTML = '<option value="">-- Select Event --</option>';
        target.disabled = !venue;

        if (!venue) {
            if (eventHelp) eventHelp.textContent = 'Select a venue to load its events.';
            return;
        }

        try {
            const response = await fetch(`../../api/get-events-by-venue.php?venue=${encodeURIComponent(venue)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();

            if (!result.success) throw new Error(result.message || 'Unable to load events.');

            if (!result.data.length) {
                target.innerHTML = '<option value="">-- No events for this venue --</option>';
                target.disabled = true;
                if (eventHelp) eventHelp.textContent = 'Create an event for this venue before adding food.';
                return;
            }

            result.data.forEach(event => {
                const option = document.createElement('option');
                option.value = event.id;
                option.textContent = `${event.title}${event.event_date ? ` — ${formatDate(event.event_date)}` : ''}`;
                if (String(event.id) === String(selectedId)) option.selected = true;
                target.appendChild(option);
            });

            target.disabled = false;
            if (eventHelp) eventHelp.textContent = `${result.data.length} event${result.data.length === 1 ? '' : 's'} available for this venue.`;
        } catch (error) {
            target.innerHTML = '<option value="">-- Could not load events --</option>';
            target.disabled = true;
            if (eventHelp) eventHelp.textContent = error.message;
        }
    }

    if (venueSelect && eventSelect) {
        const initialVenue = venueSelect.value;
        const initialEvent = eventSelect.dataset.selectedEvent || eventSelect.value;
        if (initialVenue) loadEvents(initialVenue, eventSelect, initialEvent);

        venueSelect.addEventListener('change', () => {
            const selected = venueSelect.options[venueSelect.selectedIndex];
            if (venueIdInput) venueIdInput.value = selected?.dataset?.venueId || '';
            loadEvents(venueSelect.value, eventSelect, '');
        });
        const initialSelected = venueSelect.options[venueSelect.selectedIndex];
        if (venueIdInput && !venueIdInput.value && initialSelected) venueIdInput.value = initialSelected.dataset.venueId || '';

        document.getElementById('food-form')?.addEventListener('submit', (event) => {
            if (!venueSelect.value) {
                event.preventDefault();
                venueSelect.focus();
                alert('Please select a venue first.');
                return;
            }
            if (!eventSelect.value) {
                event.preventDefault();
                eventSelect.focus();
                alert('Please select an event for this venue.');
            }
        });
    }

    if (filterVenue && filterEvent) {
        const initialFilterEvent = filterEvent.dataset.selectedEvent || '';
        filterVenue.addEventListener('change', () => loadEvents(filterVenue.value, filterEvent, ''));
        if (filterVenue.value) loadEvents(filterVenue.value, filterEvent, initialFilterEvent);
    }
});
