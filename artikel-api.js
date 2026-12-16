const container = document.getElementById('daftar-artikel');
const form = document.getElementById('form-artikel');
const pesan = document.getElementById('pesan-api');
const { api, csrf, login, admin } = container.dataset;

async function request(url, method = 'GET', payload) {
  const options = { method, headers: {} };
  if (method !== 'GET') options.headers['X-CSRF-Token'] = csrf;
  if (payload) {
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(payload);
  }
  const response = await fetch(url, options);
  const result = await response.json();
  if (!response.ok || !result.success) {
    throw new Error(result.message || `HTTP ${response.status}`);
  }
  return result;
}

function tombol(teks, aksi) {
  const b = document.createElement('button');
  b.textContent = teks;
  b.addEventListener('click', aksi);
  return b;
}

async function loadArtikel() {
  container.textContent = 'Memuat data...';           // loading state
  try {
    const { data } = await request(api);
    container.replaceChildren();
    data.forEach((artikel) => {
      const item = document.createElement('article');
      const judul = document.createElement('h3');
      const isi = document.createElement('p');
      judul.textContent = artikel.judul;              // textContent: aman dari XSS
      isi.textContent = artikel.isi;
      item.append(judul, isi);
      if (login) item.append(tombol('Ubah', () => {
        document.getElementById('artikel-id').value = artikel.id;
        document.getElementById('judul').value = artikel.judul;
        document.getElementById('isi').value = artikel.isi;
        window.scrollTo(0, 0);
      }));
      if (admin) item.append(' ', tombol('Hapus', async () => {
        if (!confirm('Hapus artikel ini?')) return;
        try {
          pesan.textContent = (await request(`${api}?id=${artikel.id}`, 'DELETE')).message;
          await loadArtikel();
        } catch (error) {
          pesan.textContent = 'Gagal: ' + error.message;
        }
      }));
      container.appendChild(item);
    });
    if (data.length === 0) container.textContent = 'Belum ada artikel.';  // empty state
  } catch (error) {
    container.textContent = 'Gagal memuat data: ' + error.message;        // error state
    console.error(error);
  }
}

if (form) {
  form.addEventListener('reset', () => { document.getElementById('artikel-id').value = ''; });
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const id = document.getElementById('artikel-id').value;
    const payload = {
      judul: document.getElementById('judul').value.trim(),
      isi: document.getElementById('isi').value.trim()
    };
    pesan.textContent = 'Mengirim data...';
    try {
      const result = await request(id ? `${api}?id=${id}` : api, id ? 'PUT' : 'POST', payload);
      pesan.textContent = result.message;
      form.reset();
      await loadArtikel();
    } catch (error) {
      pesan.textContent = 'Gagal: ' + error.message;
    }
  });
}

loadArtikel();
