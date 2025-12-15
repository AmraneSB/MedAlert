
async function apiPost(path, data) {
  const form = new FormData();
  for (const k in data) form.append(k, data[k]);
  const res = await fetch(path, { method: 'POST', body: form, credentials: 'same-origin' });
  return res.json();
}

function logout() {
  fetch('/MedAlert/api/logout.php', { credentials: 'same-origin' });
  localStorage.removeItem('medalert_user');
  location.href = '/MedAlert/connexion.html';
}

function renderHeader() {
  const ua = document.querySelector('.user-area');
  if (!ua) return;
  const user = JSON.parse(localStorage.getItem('medalert_user') || 'null');
  if (user) {
    ua.innerHTML = `Connecté·e : <strong>${user.email}</strong> <button id="logoutBtn" class="small-btn">Déconnexion</button>`;
    document.getElementById('logoutBtn').addEventListener('click', logout);
  } else {
    ua.innerHTML = `<a href="/MedAlert/connexion.html" class="small-btn">Connexion</a>`;
  }
}
