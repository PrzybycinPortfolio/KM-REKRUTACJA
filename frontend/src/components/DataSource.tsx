import { ChangeEvent, useRef, useState } from 'react';
import { DatasetInfo, REQUIRED_COLUMNS, api } from '../api';
import { formatNumber } from '../format';

interface Props {
  info: DatasetInfo | null;
  error: string | null;
  onUploaded: (info: DatasetInfo) => void;
  onReset: () => void;
}

const MAX_BYTES = 2 * 1024 * 1024;

function plural(n: number, one: string, few: string, many: string): string {
  if (n === 1) return one;
  const lastTwo = n % 100;
  const last = n % 10;
  return last >= 2 && last <= 4 && (lastTwo < 12 || lastTwo > 14) ? few : many;
}

function describeLines(info: DatasetInfo): string {
  const lines = info.skipped_lines.join(', ');
  const prefix = info.skipped_lines.length === 1 ? 'linia' : 'linie';
  return info.skipped > info.skipped_lines.length ? `${prefix} ${lines}, …` : `${prefix} ${lines}`;
}

export function DataSource({ info, error, onUploaded, onReset }: Props) {
  const inputRef = useRef<HTMLInputElement>(null);
  const [uploading, setUploading] = useState(false);
  const [uploadError, setUploadError] = useState<string | null>(null);

  const handleFile = async (e: ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = ''; // pozwala wybrać ten sam plik ponownie
    if (!file) return;

    if (file.size > MAX_BYTES) {
      setUploadError('Plik jest za duży (maksymalnie 2 MB).');
      return;
    }

    setUploading(true);
    setUploadError(null);
    try {
      onUploaded(await api.upload(file));
    } catch (err) {
      setUploadError(err instanceof Error ? err.message : 'Nie udało się wgrać pliku.');
    } finally {
      setUploading(false);
    }
  };

  const isCustom = info ? !info.default : error !== null;

  return (
    <section className="panel source" aria-label="Źródło danych">
      <div className="source__info">
        <span className="source__label">Źródło danych</span>
        {info && (
          <span className="source__file">
            <strong title={info.name}>{info.name}</strong>
            <span className={`badge ${info.default ? 'badge--default' : 'badge--custom'}`}>
              {info.default ? 'domyślny' : 'wgrany'}
            </span>
            <span className="source__rows">{formatNumber(info.rows)} rekordów</span>
          </span>
        )}
        {!info && !error && <span className="source__rows">Ładowanie…</span>}
      </div>

      <div className="source__actions">
        <input
          ref={inputRef}
          type="file"
          accept=".csv,text/csv"
          hidden
          onChange={handleFile}
        />
        <button
          type="button"
          className="btn-primary"
          disabled={uploading}
          onClick={() => inputRef.current?.click()}
        >
          {uploading ? 'Wgrywanie…' : 'Wgraj plik CSV'}
        </button>
        {isCustom && (
          <button type="button" className="btn-reset" disabled={uploading} onClick={onReset}>
            Przywróć domyślny
          </button>
        )}
      </div>

      {info && (info.skipped > 0 || info.repaired > 0) && (
        <ul className="source__notes">
          {info.skipped > 0 && (
            <li className="source__note source__note--warning">
              Pominięto {formatNumber(info.skipped)} {plural(info.skipped, 'wiersz', 'wiersze', 'wierszy')} z
              niewłaściwą liczbą kolumn ({describeLines(info)}).
            </li>
          )}
          {info.repaired > 0 && (
            <li className="source__note">
              Naprawiono {formatNumber(info.repaired)} {plural(info.repaired, 'wiersz', 'wiersze', 'wierszy')} zapisanych
              w całości w cudzysłowie (np. po zapisie w edytorze arkuszy) – zostały uwzględnione w danych.
            </li>
          )}
        </ul>
      )}

      {(uploadError || error) && (
        <p className="alert source__alert" role="alert">
          {uploadError ?? error}
        </p>
      )}

      <p className="source__hint">
        Wymagane kolumny: {REQUIRED_COLUMNS.join(', ')}. Separator przecinek lub średnik,
        maks. 2 MB. Wgrany plik jest widoczny tylko pod linkiem z tej strony i jest usuwany po 24 h.
      </p>
    </section>
  );
}
