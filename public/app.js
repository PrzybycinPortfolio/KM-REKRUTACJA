const API_URL = 'api.php';

const form = document.getElementById('filters');
const eventsBody = document.getElementById('events-body');
const eventsCount = document.getElementById('events-count');
const eventsError = document.getElementById('events-error');
const campaignsBody = document.getElementById('campaigns-body');
const campaignsError = document.getElementById('campaigns-error');

async function fetchJson(params) {
    const response = await fetch(`${API_URL}?${new URLSearchParams(params)}`);
    const body = await response.json();
    if (!response.ok) {
        throw new Error(body.error || `Błąd serwera (${response.status})`);
    }
    return body;
}

function row(cells) {
    const tr = document.createElement('tr');
    cells.forEach(({ value, className }) => {
        const td = document.createElement('td');
        td.textContent = value;
        if (className) td.className = className;
        tr.appendChild(td);
    });
    return tr;
}

function showError(el, message) {
    el.textContent = message;
    el.hidden = !message;
}

async function loadCities() {
    const { data } = await fetchJson({ resource: 'cities' });
    const select = form.elements.city;
    data.forEach((city) => select.add(new Option(city, city)));
}

async function loadEvents() {
    const params = { resource: 'events' };
    new FormData(form).forEach((value, key) => {
        if (value) params[key] = value;
    });

    try {
        const { count, data } = await fetchJson(params);
        showError(eventsError, '');
        eventsCount.textContent = `Znaleziono wydarzeń: ${count}`;
        eventsBody.replaceChildren(...data.map((e) => row([
            { value: e.event_id },
            { value: e.event_date },
            { value: e.city },
            { value: e.category },
            { value: e.tickets_sold, className: 'num' },
            { value: e.sold_out ? 'tak' : 'nie' },
        ])));
    } catch (err) {
        showError(eventsError, err.message);
        eventsCount.textContent = '';
        eventsBody.replaceChildren();
    }
}

async function loadCampaigns() {
    try {
        const { data } = await fetchJson({ resource: 'campaigns' });
        campaignsBody.replaceChildren(...data.map((c, i) => row([
            { value: i + 1 },
            { value: c.utm_campaign },
            { value: c.tickets_sold, className: 'num' },
        ])));
    } catch (err) {
        showError(campaignsError, err.message);
    }
}

form.addEventListener('submit', (e) => {
    e.preventDefault();
    loadEvents();
});

form.addEventListener('reset', () => {
    setTimeout(loadEvents); // po wyczyszczeniu pól
});

loadCities().catch((err) => showError(eventsError, err.message));
loadEvents();
loadCampaigns();
