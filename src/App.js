import { useEffect, useMemo, useState } from 'react';
import './App.css';

const API_URL = process.env.REACT_APP_API_URL || 'http://localhost:8000';
const TOKEN_KEY = 'milling-alerts-api-token';

function App() {
  const [token, setToken] = useState(() => sessionStorage.getItem(TOKEN_KEY) || '');
  const [showToken, setShowToken] = useState(false);
  const [apiUrl, setApiUrl] = useState(API_URL);
  const [threshold, setThreshold] = useState('60');
  const [startDate, setStartDate] = useState('');
  const [endDate, setEndDate] = useState('');
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const records = data?.records?.data || [];
  const currentPage = data?.records?.current_page || 1;
  const lastPage = data?.records?.last_page || 1;
  const apiRoot = useMemo(() => apiUrl.trim().replace(/\/+$/, ''), [apiUrl]);

  async function loadAlerts(nextPage = 1, credentials = token) {
    if (!credentials.trim()) {
      setError('Ilagay ang iyong Sanctum API token para makuha ang mga batch.');
      return;
    }
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams({ threshold, page: String(nextPage) });
      if (startDate) params.set('start_date', startDate);
      if (endDate) params.set('end_date', endDate);
      const response = await fetch(`${apiRoot}/api/milling-records/low-recovery?${params}`, {
        headers: { Accept: 'application/json', Authorization: `Bearer ${credentials.trim()}` },
      });
      const payload = await response.json().catch(() => ({}));
      if (!response.ok) {
        if (response.status === 401 || response.status === 403) {
          throw new Error('Hindi tinanggap ang token o wala itong access. Tingnan ang API token at subukan ulit.');
        }
        throw new Error(payload.message || `Hindi makuha ang records (HTTP ${response.status}).`);
      }
      setData(payload.data || null);
      sessionStorage.setItem(TOKEN_KEY, credentials.trim());
    } catch (requestError) {
      setData(null);
      setError(requestError.message || 'Hindi maabot ang Laravel API. Tiyaking tumatakbo ito at tama ang API address.');
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    const savedToken = sessionStorage.getItem(TOKEN_KEY);
    if (savedToken) loadAlerts(1, savedToken);
    // Load once when the page opens if a token was saved in this tab.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  function submit(event) {
    event.preventDefault();
    loadAlerts(1);
  }

  return (
    <div className="app-shell">
      <header className="topbar">
        <a className="brand" href="/" aria-label="GrainMill home">
          <span className="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 19c0-6.8 4.2-11.7 14-14-1 9.8-5.1 14-12 14H5Z" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round"/><path d="M5 20c2.7-4 6-6.8 10-9" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"/></svg></span>
          <span>GrainMill</span><span className="brand-divider">/</span><span className="brand-section">Operations</span>
        </a>
        <span className="system-label"><span className="system-dot" /> Milling monitor</span>
      </header>

      <main>
        <section className="hero">
          <div>
            <p className="eyebrow"><span className="eyebrow-line" /> MILLING QUALITY MONITOR</p>
            <h1>Recovery alerts</h1>
            <p className="hero-copy">Review batches with a lower milling recovery rate. Adjust the threshold or date range to find batches that need a closer look.</p>
          </div>
          <div className="hero-badge"><span className="badge-icon">↘</span><span>Batch performance<br/><strong>at a glance</strong></span></div>
        </section>

        <form className="filter-panel" onSubmit={submit}>
          <div className="filter-heading"><div><span className="filter-kicker">FILTERS</span><h2>Set your alert criteria</h2></div><span className="secure-note"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5 8V6a5 5 0 0 1 10 0v2m-11 0h12v9H4V8Z" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/><circle cx="10" cy="12" r="1" fill="currentColor"/></svg> Token stays in this tab</span></div>
          <div className="filter-grid">
            <label className="field field-token"><span>API access token</span><div className="token-input-wrap"><input type={showToken ? 'text' : 'password'} value={token} onChange={(event) => setToken(event.target.value)} placeholder="Paste Sanctum token" autoComplete="off" required/><button type="button" className="show-token" onClick={() => setShowToken(!showToken)}>{showToken ? 'Hide' : 'Show'}</button></div></label>
            <label className="field"><span>Laravel API address</span><input value={apiUrl} onChange={(event) => setApiUrl(event.target.value)} placeholder="http://localhost:8000" required/></label>
            <label className="field"><span>Alert below recovery</span><div className="number-wrap"><input type="number" min="0" max="100" step="0.1" value={threshold} onChange={(event) => setThreshold(event.target.value)} required/><span>%</span></div></label>
            <label className="field"><span>From date</span><input type="date" value={startDate} max={endDate || undefined} onChange={(event) => setStartDate(event.target.value)}/></label>
            <label className="field"><span>To date</span><input type="date" value={endDate} min={startDate || undefined} onChange={(event) => setEndDate(event.target.value)}/></label>
            <button className="primary-button" type="submit" disabled={loading}><span>{loading ? 'Checking batches…' : 'Check batches'}</span><span aria-hidden="true">{loading ? '◌' : '→'}</span></button>
          </div>
          <div className="filter-footnote"><span className="info-icon">i</span> API address comes from <code>REACT_APP_API_URL</code>, or defaults to <code>http://localhost:8000</code>.</div>
        </form>

        <section className="overview-row" aria-live="polite">
          <div className="overview-title"><span className="overview-icon">!</span><div><span className="overview-label">BATCHES NEEDING REVIEW</span><strong>{data ? data.alert_count ?? 0 : '—'}</strong></div></div>
          <div className="threshold-chip"><span className="chip-dot"/> Showing batches under <strong>{threshold || 0}%</strong></div>
        </section>

        <section className="results-panel">
          <div className="results-header"><div><h2>Low recovery batches</h2><p>{loading ? 'Fetching the latest milling records…' : data ? `Sorted from lowest recovery rate · ${records.length} shown on this page` : 'Batch details and milling performance'}</p></div><span className="record-count">{data ? `${data.alert_count ?? 0} ${data.alert_count === 1 ? 'batch' : 'batches'}` : 'Awaiting data'}</span></div>
          {error && <div className="feedback error-feedback" role="alert"><span className="feedback-symbol">!</span><span><strong>Hindi ma-load ang alerts</strong>{error}</span></div>}
          {!error && loading && <div className="loading-state"><span className="spinner"/> Kumukuha ng milling data…</div>}
          {!error && !loading && !data && <div className="empty-state"><span className="empty-illustration">⌁</span><strong>Handa nang tingnan ang milling data</strong><span>Ilagay ang API token at piliin ang <b>Check batches</b> para makita ang recovery alerts.</span></div>}
          {!error && !loading && data && records.length === 0 && <div className="empty-state success-empty"><span className="empty-illustration">✓</span><strong>Walang low recovery batches</strong><span>Walang batch na bumaba sa threshold sa napiling date range.</span></div>}
          {!error && !loading && data && records.length > 0 && <>
            <div className="table-scroll"><table><thead><tr><th>Batch / variety</th><th>Milling date</th><th>Rice input</th><th>Milled output</th><th>Recovery rate</th><th>Operator</th><th>Status</th></tr></thead><tbody>{records.map((record) => <tr key={record.id}><td><span className="batch-name">{record.batch_number || `Batch #${record.id}`}</span><span className="variety-name">{record.rice_variety || record.grain_assessment?.rice_variety || 'Variety not specified'}</span></td><td>{record.milling_date || '—'}</td><td>{record.rice_input_kg == null ? '—' : `${record.rice_input_kg} kg`}</td><td>{record.milled_output_kg == null ? '—' : `${record.milled_output_kg} kg`}</td><td><span className="rate-badge"><span/>{record.milling_recovery_rate ?? '—'}%</span></td><td>{record.user?.name || '—'}</td><td><span className="status-label">{record.status || '—'}</span></td></tr>)}</tbody></table></div>
            {lastPage > 1 && <div className="pagination"><span>Page {currentPage} of {lastPage}</span><div><button type="button" disabled={currentPage <= 1 || loading} onClick={() => loadAlerts(currentPage - 1)}>← Previous</button><button type="button" disabled={currentPage >= lastPage || loading} onClick={() => loadAlerts(currentPage + 1)}>Next →</button></div></div>}
          </>}
        </section>
        <p className="disclaimer">Recovery rate compares milled output with rice input. Alerts are a review prompt—check batch conditions before taking action.</p>
      </main>
    </div>
  );
}

export default App;