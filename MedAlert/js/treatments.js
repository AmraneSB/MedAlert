

async function fetchMeds() {
  const res = await fetch('/MedAlert/api/medicines.php');
  return res.json();
}

async function fetchTreatments() {
  const res = await fetch('/MedAlert/api/treatments.php', { credentials:"same-origin" });
  return res.json();
}

async function loadMedicinesDropdown() {
  const meds = await fetchMeds();
  const sel = document.getElementById('treat-med');
  if (!sel) return;

  sel.innerHTML = meds.map(m => `<option value="${m.id}">${m.name} (${m.dose})</option>`).join('');
}

async function loadTreatmentsList() {
  const data = await fetchTreatments();
  const list = document.getElementById('treatList');
  if (!list) return;

  if (!data.length) {
    list.innerHTML = "Aucun traitement.";
    return;
  }

  list.innerHTML = data.map(t => `
    <div class="card">
      <strong>${t.medicine_name}</strong><br>
      ${t.start_date} → ${t.end_date || "Indéfini"}<br>
      Récurrence : ${t.recurrence}<br>
      <a href="/MedAlert/treatment_edit.html?id=${t.id}" class="small-btn">Modifier</a>
    </div>
  `).join('');
}

async function createTreatment() {
  const f = new FormData();
  f.append('medicine_id', document.getElementById('treat-med').value);
  f.append('start_date', document.getElementById('treat-start').value);
  f.append('end_date', document.getElementById('treat-end').value);
  f.append('recurrence', document.getElementById('treat-recurrence').value);

  const res = await fetch('/MedAlert/api/treatments.php', {
    method:'POST',
    credentials:'same-origin',
    body: f
  });

  const j = await res.json();
  if (j.ok) {
    alert("Traitement créé !");
    location.reload();
  } else alert("Erreur : " + j.message);
}

/* -------------------------
   PAGE EDITION TRAITEMENT
------------------------- */

async function loadTreatmentEditPage() {
  const url = new URL(location.href);
  const id = url.searchParams.get("id");
  if (!id) return;

  const all = await fetchTreatments();
  const t = all.find(e => e.id == id);

  const ti = document.getElementById('treatInfo');

  if (!t) {
    ti.innerHTML = "Traitement introuvable.";
    return;
  }

  document.getElementById('treatTitle').innerText = `Traitement - ${t.medicine_name}`;

  ti.innerHTML = `
    <div><strong>Médicament :</strong> ${t.medicine_name} (${t.dose})</div>
    <div><strong>Début :</strong> ${t.start_date}</div>
    <div><strong>Fin :</strong> ${t.end_date || "Indéfini"}</div>
    <div><strong>Récurrence :</strong> ${t.recurrence}</div>
  `;

  await loadScheduleTimes(id);
}

async function loadScheduleTimes(treatment_id) {
  const res = await fetch('/MedAlert/api/schedule_times.php?treatment_id=' + treatment_id);
  const times = await res.json();

  const list = document.getElementById('timeList');
  list.innerHTML = times.map(t => `
    <div class="card">
      ${t.scheduled_time}
      <button class="small-btn" onclick="deleteTime(${t.id}, ${treatment_id})">Supprimer</button>
    </div>
  `).join('');
}

async function addTime(treatment_id) {
  const t = document.getElementById('newTime').value;
  if (!t) return alert("Choisissez une heure");

  const f = new FormData();
  f.append("treatment_id", treatment_id);
  f.append("scheduled_time", t);

  const res = await fetch('/MedAlert/api/schedule_times.php', {
    method:"POST",
    credentials:"same-origin",
    body:f
  });

  const j = await res.json();
  if (j.ok) {
    loadScheduleTimes(treatment_id);
    document.getElementById('newTime').value = "";
  }
}

async function deleteTime(id, treatment_id) {
  await fetch('/MedAlert/api/schedule_times.php', {
    method:"DELETE",
    credentials:"same-origin",
    body: new URLSearchParams({ id })
  });
  loadScheduleTimes(treatment_id);
}


/* INITIALISATION */

document.addEventListener("DOMContentLoaded", async ()=>{
  renderHeader();

  if (document.getElementById('addTreatBtn')) {
    await loadMedicinesDropdown();
    await loadTreatmentsList();
    document.getElementById('addTreatBtn').onclick = createTreatment;
  }

  if (location.pathname.endsWith("treatment_edit.html")) {
    await loadTreatmentEditPage();
    const url = new URL(location.href);
    const id = url.searchParams.get("id");
    document.getElementById('addTimeBtn').onclick = ()=> addTime(id);
  }
});
