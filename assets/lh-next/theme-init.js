try {
  const preference = localStorage.getItem('lh-theme')||localStorage.getItem('lh-preview-theme');
  if (preference === 'light' || preference === 'dark') document.documentElement.dataset.theme = preference;
} catch {}
