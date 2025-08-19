const form = document.getElementById('captionForm');
const resultsContainer = document.getElementById('results');
const emptyState = document.getElementById('emptyState');
const quotaNum = document.getElementById('quotaNum');
const clearBtn = document.getElementById('clearBtn');

function setLoading(isLoading) {
  const submitBtn = document.getElementById('submit');
  if (submitBtn) submitBtn.disabled = isLoading;
}

function showResults(captions) {
  emptyState.style.display = 'none';
  resultsContainer.innerHTML = '';
  captions.forEach((text, idx) => {
    const card = document.createElement('div');
    card.classList.add('result-card');

    card.innerHTML = `
      <textarea readonly>${text}</textarea>
      <button class="btn btn-secondary copyBtn">Copy</button>
    `;

    const copyBtn = card.querySelector('.copyBtn');
    copyBtn.addEventListener('click', () => {
      navigator.clipboard.writeText(text).then(() => {
        const toast = document.getElementById('toast');
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 1500);
      });
    });

    resultsContainer.appendChild(card);
  });
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setLoading(true);

  const formData = new FormData(form);
  const data = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('backend.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });

    const result = await res.json();

    if (result.success) {
      showResults(result.captions); // sekarang menerima array
      if (result.quota !== undefined) quotaNum.textContent = result.quota;
    } else {
      alert(result.error || 'Terjadi kesalahan.');
    }
  } catch (err) {
    console.error(err);
    alert('Gagal terhubung ke server.');
  } finally {
    setLoading(false);
  }
});

clearBtn.addEventListener('click', () => {
  form.reset();
  resultsContainer.innerHTML = '';
  emptyState.style.display = 'block';
});

async function loadQuota() {
  try {
    const res = await fetch('backend.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({}) // kirim kosong
    });
    const result = await res.json();
    if (result.quota !== undefined) {
      quotaNum.textContent = result.quota;
    }
  } catch (err) {
    console.error('Gagal load kuota:', err);
  }
}

// panggil saat page load
loadQuota();
