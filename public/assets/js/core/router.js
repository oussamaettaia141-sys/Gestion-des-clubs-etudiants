export function getRoute() {
  const raw = (location.hash || '#home').replace(/^#\/?/, '');
  const parts = raw.split('/').filter(Boolean);
  return {
    root: parts[0] || 'home',
    page: parts[1] || '',
    id: parts[2] || '',
  };
}
