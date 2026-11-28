import { CampaignItem } from '../api';
import { formatNumber } from '../format';

export function CampaignRanking({ campaigns }: { campaigns: CampaignItem[] }) {
  if (campaigns.length === 0) {
    return <p className="empty">Brak danych o kampaniach.</p>;
  }

  const max = campaigns[0].tickets_sold || 1;

  return (
    <ol className="ranking">
      {campaigns.map((c, i) => (
        <li key={c.utm_campaign} className="ranking__item">
          <span className="ranking__pos">{i + 1}</span>
          <div className="ranking__body">
            <div className="ranking__row">
              <span className="ranking__name" title={c.utm_campaign}>
                {c.utm_campaign}
              </span>
              <span className="ranking__value">{formatNumber(c.tickets_sold)}</span>
            </div>
            <div className="ranking__bar" aria-hidden="true">
              <span style={{ width: `${(c.tickets_sold / max) * 100}%` }} />
            </div>
          </div>
        </li>
      ))}
    </ol>
  );
}
