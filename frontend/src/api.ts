export type Category = 'kids' | 'adults';

export interface EventItem {
  event_id: string;
  event_date: string;
  city: string;
  category: Category;
  tickets_sold: number;
  sold_out: boolean;
}

export interface CampaignItem {
  utm_campaign: string;
  tickets_sold: number;
}

export interface DatasetInfo {
  dataset: string | null;
  name: string;
  default: boolean;
  rows: number;
  /** wiersze pominięte z powodu błędnej liczby kolumn */
  skipped: number;
  /** numery linii pierwszych (maks. 10) pominiętych wierszy */
  skipped_lines: number[];
  /** wiersze zapisane w całości w cudzysłowie, rozpakowane przez parser */
  repaired: number;
}

export interface Filters {
  city: string;
  date_from: string;
  date_to: string;
  category: '' | Category;
}

export const emptyFilters: Filters = { city: '', date_from: '', date_to: '', category: '' };

export const REQUIRED_COLUMNS = [
  'event_id',
  'event_date',
  'city',
  'category',
  'ticket_qty',
  'status',
  'utm_campaign',
];

const API_URL = 'api.php';

async function parseResponse<T>(response: Response): Promise<T> {
  let body: unknown;
  try {
    body = await response.json();
  } catch {
    throw new Error(`Nieprawidłowa odpowiedź serwera (${response.status})`);
  }

  if (!response.ok) {
    const message = (body as { error?: string }).error;
    throw new Error(message ?? `Błąd serwera (${response.status})`);
  }

  return body as T;
}

async function request<T>(params: Record<string, string | null>, signal?: AbortSignal): Promise<T> {
  const query = new URLSearchParams(
    Object.entries(params).filter((entry): entry is [string, string] => !!entry[1]),
  );

  return parseResponse<T>(await fetch(`${API_URL}?${query}`, { signal }));
}

export const api = {
  events: (filters: Filters, dataset: string | null, signal?: AbortSignal) =>
    request<{ count: number; data: EventItem[] }>({ resource: 'events', dataset, ...filters }, signal)
      .then((r) => r.data),

  campaigns: (dataset: string | null, signal?: AbortSignal) =>
    request<{ data: CampaignItem[] }>({ resource: 'campaigns', dataset }, signal).then((r) => r.data),

  cities: (dataset: string | null, signal?: AbortSignal) =>
    request<{ data: string[] }>({ resource: 'cities', dataset }, signal).then((r) => r.data),

  info: (dataset: string | null, signal?: AbortSignal) =>
    request<DatasetInfo>({ resource: 'info', dataset }, signal),

  upload: async (file: File): Promise<DatasetInfo> => {
    const body = new FormData();
    body.append('file', file);

    return parseResponse<DatasetInfo>(
      await fetch(`${API_URL}?resource=upload`, { method: 'POST', body }),
    );
  },
};
