

let _scheduledTimeouts = [];
let _schedulingInProgress = false;

function _log(...args) { console.debug('[reminder]', ...args); }
function _warn(...args) { console.warn('[reminder]', ...args); }
function _err(...args) { console.error('[reminder]', ...args); }

/* -----------------------------
   UTIL: nettoie tous les timers planifiés
------------------------------*/
function clearAllScheduled() {
  _log('clearAllScheduled: clearing', _scheduledTimeouts.length, 'timers');
  _scheduledTimeouts.forEach(t => clearTimeout(t));
  _scheduledTimeouts = [];
}

/* -----------------------------
   PARSE time -> ms delay
   Accepte HH:MM ou HH:MM:SS
------------------------------*/
function parseTimeToNextDelay(timeStr) {
  if (!timeStr) return 0;
  const parts = timeStr.split(':').map(p => parseInt(p, 10) || 0);
  const now = new Date();
  const target = new Date(now);
  target.setHours(parts[0] || 0, parts[1] || 0, parts[2] || 0, 0);
  if (target.getTime() <= now.getTime()) {
    target.setDate(target.getDate() + 1);
  }
  return target.getTime() - now.getTime();
}

/* -----------------------------
   sollicitie un rappel pour un traitement à une heure donnée
   - replanifie le rappel pour le jour suivant après exécution
------------------------------*/
async function scheduleReminderAt(treatment, timeStr) {
  try {
    const delay = parseTimeToNextDelay(timeStr);
    if (isNaN(delay) || delay <= 0) {
      _warn('scheduleReminderAt: invalid delay for', treatment, timeStr);
    }

    const to = setTimeout(async () => {
      try {
        const title = 'Rappel Médicament';
        const body = `Avez-vous pris ${treatment.medicine_name} ?`;

        // montrer notification via service worker si possible
        if ('serviceWorker' in navigator) {
          const reg = await navigator.serviceWorker.getRegistration();
          if (reg && Notification.permission === 'granted') {
            reg.showNotification(title, {
              body,
              icon: '/MedAlert/icons/icon-192.png',
              data: { medicine_id: treatment.medicine_id, treatment_id: treatment.id }
            });
          } else {
            // fallback
            console.info('Notification fallback (no SW reg or permission)');
            alert(body);
          }
        } else {
          alert(body);
        }

        // montrer la question vocale si l'onglet est actif
        if (document.visibilityState === 'visible') {
          askVoice(treatment.medicine_id, treatment.medicine_name);
        }

        // prochain rappel
        scheduleReminderAt(treatment, timeStr);
      } catch (e) {
        _err('timer callback error', e);
      }
    }, delay);

    _scheduledTimeouts.push(to);
    _log('Scheduled reminder for', treatment.medicine_name, 'at', timeStr, '(in ms:', delay+')');
    return true;
  } catch (e) {
    _err('scheduleReminderAt error', e);
    return false;
  }
}

/* -----------------------------
   scheduleAllReminders
   - protege contre appels concurrents

------------------------------*/
async function scheduleAllReminders() {
  if (_schedulingInProgress) {
    _log('scheduleAllReminders: already in progress, returning');
    return;
  }
  _schedulingInProgress = true;

  try {
    clearAllScheduled();

    _log('scheduleAllReminders: fetching treatments...');
    const res = await fetch('/MedAlert/api/treatments.php', { credentials: 'same-origin' });

    if (!res.ok) {
      if (res.status === 401) {
        _warn('Not authenticated (401). Please login first.');
      } else {
        _warn('treatments.php returned non-ok status', res.status);
      }
      _schedulingInProgress = false;
      return;
    }

    let treatments = [];
    try {
      treatments = await res.json();
    } catch (e) {
      _err('Invalid JSON from treatments.php', e);
      _schedulingInProgress = false;
      return;
    }

    if (!Array.isArray(treatments) || treatments.length === 0) {
      _log('No treatments found for user (or empty array).');
      _schedulingInProgress = false;
      // Mise à jour UI
      await loadNextReminder();
      await loadUpcoming();
      return;
    }

    _log('Found', treatments.length, 'treatments. Loading schedule_times for each...');

    // charge tous les schedule_times en parallèle
    const fetchPromises = treatments.map(async (t) => {
      try {
        const stRes = await fetch('/MedAlert/api/schedule_times.php?treatment_id=' + encodeURIComponent(t.id), { credentials: 'same-origin' });
        if (!stRes.ok) {
          _warn('schedule_times.php non-ok for treatment', t.id, stRes.status);
          return { t, times: [] };
        }
        const times = await stRes.json();
        return { t, times };
      } catch (e) {
        _err('Error fetching schedule_times for', t.id, e);
        return { t, times: [] };
      }
    });

    const all = await Promise.all(fetchPromises);

    // chaque traitement + ses horaires
    let scheduledCount = 0;
    for (const item of all) {
      const t = item.t;
      const times = item.times || [];
      if (!times.length) {
        _log('No times for treatment', t.id, t.medicine_name);
        continue;
      }
      for (const s of times) {
        if (s.scheduled_time) {
          const ok = await scheduleReminderAt(t, s.scheduled_time);
          if (ok) scheduledCount++;
        } else {
          _warn('schedule entry missing scheduled_time', s);
        }
      }
    }

    _log('scheduleAllReminders finished. Scheduled reminders count:', scheduledCount);
    // update UI
    await loadNextReminder();
    await loadUpcoming();

  } catch (e) {
    _err('scheduleAllReminders fatal error', e);
  } finally {
    _schedulingInProgress = false;
  }
}

/* -----------------------------
   PUBLIC helper: refreshReminders()
   - etre appelé après ajout/suppression traitement ou horaire
------------------------------*/
async function refreshReminders() {
  _log('refreshReminders: clearing and re-scheduling');
  clearAllScheduled();
  await scheduleAllReminders();
}

/* -----------------------------
   loadNextReminder() & loadUpcoming()
   
------------------------------*/
async function loadNextReminder(){
  try {
    const res = await fetch('/MedAlert/api/next_reminder.php', { credentials: 'same-origin' });
    if (!res.ok) {
      _warn('next_reminder.php returned non-ok status', res.status);
      document.getElementById('nextReminder').innerText = 'Erreur récupération rappel';
      document.getElementById('voiceControls').innerHTML = '';
      return;
    }
    const j = await res.json();
    const el = document.getElementById('nextReminder');
    const vc = document.getElementById('voiceControls');
    if (!j.ok || !j.next) {
      if (el) el.innerText = 'Aucun rappel trouvé.';
      if (vc) vc.innerHTML = '';
      _log('loadNextReminder: no next reminder');
      return;
    }
    const next = j.next;
    if (el) el.innerHTML = `Prochain rappel : <strong>${next.name}</strong> à ${next.scheduled_time}`;
    if (vc) {
      vc.innerHTML = `<button id="askVoice" class="small-btn">Lancer question vocale</button>`;
      const btn = document.getElementById('askVoice');
      if (btn) btn.onclick = ()=> askVoice(next.medicine_id, next.name);
    }
    _log('loadNextReminder: next=', next);
  } catch (e) {
    _err('loadNextReminder error', e);
  }
}

async function loadUpcoming(){
  try {
    const res = await fetch('/MedAlert/api/next_reminder.php', { credentials:'same-origin' });
    if (!res.ok) {
      _warn('next_reminder returned non-ok', res.status);
      document.getElementById('listUpcoming').innerText = 'Erreur';
      return;
    }
    const j = await res.json();
    const list = document.getElementById('listUpcoming');
    if (!j.ok || !j.next) {
      if (list) list.innerText = 'Aucun rappel';
      _log('loadUpcoming: none');
      return;
    }
    const safeName = JSON.stringify(j.next.name);
    if (list) list.innerHTML = `
      <div class="card">
        <strong>${j.next.name}</strong> - ${j.next.scheduled_time}
        <button class="small-btn" onclick="askVoice(${j.next.medicine_id}, ${safeName})">Question vocale</button>
      </div>
    `;
    _log('loadUpcoming: rendered next');
  } catch (e) {
    _err('loadUpcoming error', e);
  }
}

/* -----------------------------
   TTS / askVoice
------------------------------*/
function speakText(text) {
  if (!('speechSynthesis' in window)) { alert('TTS non supporte'); return; }
  const u = new SpeechSynthesisUtterance(text);
  u.lang = 'fr-FR';
  window.speechSynthesis.cancel();
  window.speechSynthesis.speak(u);
}

async function askVoice(medicine_id, name) {
  const text = `Avez vous pris le médicament ${name} ? Si oui, appuyez sur le bouton vert. Sinon appuyez sur le bouton rouge.`;
  speakText(text);
  const overlay = document.createElement('div');
  overlay.style.position='fixed';overlay.style.left=0;overlay.style.top=0;overlay.style.right=0;overlay.style.bottom=0;overlay.style.background='rgba(0,0,0,0.5)';overlay.style.display='flex';overlay.style.alignItems='center';overlay.style.justifyContent='center';overlay.style.zIndex=9999;
  overlay.innerHTML = `<div class="card" style="max-width:420px;text-align:center"><h3>${name}</h3><p>${text}</p><div style="display:flex;gap:12px;justify-content:center"><button id="yesBtn" style="background:green">Oui</button><button id="noBtn" style="background:red">Non</button></div><div style="margin-top:8px"><button id="closeBtn" class="small-btn">Fermer</button></div></div>`;
  document.body.appendChild(overlay);
  overlay.querySelector('#yesBtn').addEventListener('click', async ()=>{
    await fetch('/MedAlert/api/voice_confirm.php', { method:'POST', body: new URLSearchParams({ medicine_id, yes_no:'yes' }), credentials:'same-origin' });
    alert('Enregistre comme pris');
    document.body.removeChild(overlay);
    // rafraichir UI
    await loadNextReminder();
    await loadUpcoming();
  });
  overlay.querySelector('#noBtn').addEventListener('click', async ()=>{
    await fetch('/MedAlert/api/voice_confirm.php', { method:'POST', body: new URLSearchParams({ medicine_id, yes_no:'no' }), credentials:'same-origin' });
    alert('Enregistre comme non pris');
    document.body.removeChild(overlay);
    await loadNextReminder();
    await loadUpcoming();
  });
  overlay.querySelector('#closeBtn').addEventListener('click', ()=> document.body.removeChild(overlay));
}

/* -----------------------------
   Exportes pour usage global
------------------------------*/
window.scheduleAllReminders = scheduleAllReminders;
window.refreshReminders = refreshReminders;
window.loadNextReminder = loadNextReminder;
window.loadUpcoming = loadUpcoming;
