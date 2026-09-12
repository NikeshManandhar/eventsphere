document.addEventListener('DOMContentLoaded', () => {
    const venue = document.getElementById('service-venue');
    const event = document.getElementById('service-event');
    const selected = event?.dataset.selectedEvent || '';
    const filterVenue = document.getElementById('filter-service-venue');
    const filterEvent = document.getElementById('filter-service-event');

    async function loadEvents(venueName, target, selectedId = '') {
        if (!target) return;
        target.innerHTML = '<option value="">Loading events...</option>';
        target.disabled = true;
        if (!venueName) {
            target.innerHTML = '<option value="">-- Select Event --</option>';
            return;
        }
        try {
            const res = await fetch(`../../api/get-events-by-venue.php?venue=${encodeURIComponent(venueName)}`, {headers:{'Accept':'application/json'}});
            const json = await res.json();
            target.innerHTML = '<option value="">-- Select Event --</option>';
            (json.data || []).forEach(ev => {
                const option = document.createElement('option');
                option.value = ev.id;
                option.textContent = `${ev.title}${ev.event_date ? ' — ' + new Date(ev.event_date + 'T00:00:00').toLocaleDateString('en-GB', {day:'2-digit', month:'short', year:'numeric'}) : ''}`;
                if (String(ev.id) === String(selectedId)) option.selected = true;
                target.appendChild(option);
            });
            target.disabled = false;
        } catch (e) {
            target.innerHTML = '<option value="">-- Could not load events --</option>';
        }
    }

    venue?.addEventListener('change', () => loadEvents(venue.value, event, ''));
    if (venue && event && venue.value) loadEvents(venue.value, event, selected);

    filterVenue?.addEventListener('change', () => loadEvents(filterVenue.value, filterEvent, ''));
    if (filterVenue && filterEvent && filterVenue.value) loadEvents(filterVenue.value, filterEvent, '');
});
