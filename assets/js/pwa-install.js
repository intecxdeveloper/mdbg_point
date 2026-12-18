(() => {
  const KEY = 'mdbg_point_pwa_seen';
  const COPY = {
    ms: {
      title: 'Tambah ke skrin utama',
      lead: 'Chrome tidak boleh “Pasang apl” di sini. Tambah pintasan — ikon MDBG Point akan muncul seperti aplikasi.',
      later: 'Nanti',
      done: 'Selesai',
      note: 'Jika nampak “This app cannot be installed”, abaikan. Itu butang Pasang — jangan ketik.',
      s1: 'Ketik ⋮ di penjuru kanan atas Chrome',
      s2: 'Pilih Pasang apl dan cipta pintasan',
      s3: 'Ketik Cipta pintasan, kemudian Tambah',
      samsungLead: 'Tambah MDBG Point ke skrin utama Samsung Internet.',
      samsung1: 'Ketik ⋮ bawah skrin',
      samsung2: 'Tambah halaman ke → Skrin utama',
      ios: 'iPhone: ketik Kongsi, kemudian Tambah ke Skrin Utama.',
    },
    en: {
      title: 'Add to Home Screen',
      lead: 'Chrome cannot “Install app” on this network. Add a shortcut — MDBG Point appears on the home screen like an app.',
      later: 'Later',
      done: 'Done',
      note: 'If you see “This app cannot be installed”, ignore it. That is the Install row — do not tap it.',
      s1: 'Tap ⋮ at the top right in Chrome',
      s2: 'Choose Install app and create shortcut',
      s3: 'Tap Create shortcut, then Add',
      samsungLead: 'Add MDBG Point to the home screen in Samsung Internet.',
      samsung1: 'Tap ⋮ at the bottom',
      samsung2: 'Add page to → Home screen',
      ios: 'iPhone: tap Share, then Add to Home Screen.',
    },
  };

  const lang = () => (localStorage.getItem('mdbg_point_lang') === 'en' ? 'en' : 'ms');
  const t = (key) => COPY[lang()][key];

  const isStandalone = () =>
    window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone === true
    || document.referrer.startsWith('android-app://');

  const isIos = () => /iphone|ipad|ipod/i.test(navigator.userAgent);
  const isSamsung = () => /SamsungBrowser/i.test(navigator.userAgent);

  function applyCopy(root) {
    root.querySelector('[data-pwa="title"]').textContent = t('title');
    root.querySelector('[data-pwa="later"]').textContent = t('done');
    const lead = root.querySelector('[data-pwa="lead"]');
    const steps = root.querySelector('[data-pwa="steps"]');
    const note = root.querySelector('[data-pwa="note"]');
    if (isIos()) {
      lead.textContent = t('ios');
      steps.innerHTML = '';
      note.hidden = true;
      return;
    }
    if (isSamsung()) {
      lead.textContent = t('samsungLead');
      steps.innerHTML = `<li>${t('samsung1')}</li><li>${t('samsung2')}</li>`;
      note.hidden = true;
      return;
    }
    lead.textContent = t('lead');
    steps.innerHTML = `<li>${t('s1')}</li><li>${t('s2')}</li><li>${t('s3')}</li>`;
    note.hidden = false;
    note.textContent = t('note');
  }

  function markSeen() {
    localStorage.setItem(KEY, '1');
  }

  function hide(root) {
    root.classList.remove('open');
  }

  function show(root, force) {
    if (isStandalone()) return;
    applyCopy(root);
    root.classList.add('open');
    if (!force) markSeen();
  }

  function mount() {
    if (document.getElementById('pwaInstall')) return document.getElementById('pwaInstall');
    const wrap = document.createElement('div');
    wrap.id = 'pwaInstall';
    wrap.className = 'pwa-install';
    wrap.innerHTML = `
      <div class="pwa-card" role="dialog" aria-modal="true" aria-labelledby="pwaTitle">
        <img src="/mdbg_point/assets/icons/icon-192.png" alt="">
        <h2 id="pwaTitle" data-pwa="title">Tambah ke skrin utama</h2>
        <p data-pwa="lead"></p>
        <ol class="pwa-steps" data-pwa="steps"></ol>
        <p class="pwa-note" data-pwa="note"></p>
        <div class="pwa-actions">
          <button type="button" class="btn btn-primary" data-pwa="later">Selesai</button>
        </div>
      </div>`;
    document.body.appendChild(wrap);
    wrap.addEventListener('click', (e) => {
      if (e.target === wrap) { markSeen(); hide(wrap); }
    });
    wrap.querySelector('[data-pwa="later"]').addEventListener('click', () => { markSeen(); hide(wrap); });
    return wrap;
  }

  window.addEventListener('appinstalled', () => {
    markSeen();
    const root = document.getElementById('pwaInstall');
    if (root) hide(root);
  });

  window.MdbgPwa = {
    show() {
      show(mount(), true);
    },
    applyLang() {
      const root = document.getElementById('pwaInstall');
      if (root) applyCopy(root);
    },
  };

  document.addEventListener('DOMContentLoaded', () => {
    const root = mount();
    if (isStandalone() || localStorage.getItem(KEY)) return;
    window.setTimeout(() => show(root, false), 600);
  });
})();
