import { get, post } from './core/api.js';
import { state } from './core/state.js';
import { getRoute } from './core/router.js';
import { esc, frDate } from './core/formatters.js';
import { empty, pill, toast } from './components/ui.js';
import { appShell } from './components/shell.js';
import { closeModal, openClubModal, openDecisionModal, openMembershipModal } from './components/modal.js';
import { landingView, loadLanding } from './pages/public.js';
import { loginView, otpView, registerView, waitingView } from './pages/auth.js';
import { bindAdmin } from './pages/admin.js';
import { bindClub, boardRow, poleRow } from './pages/club.js';
import { bindStudent } from './pages/student.js';

const root = document.getElementById('app-root');

function syncUserPayload(me) {
  state.user = me.user;
  state.club = me.club;
  state.unreadNotifications = Number(me.unread_notifications || 0);
  if (me.csrf) {
    state.csrf = me.csrf;
  }
}

async function bindPage(route) {
  if (route.root === 'admin') return bindAdmin(route);
  if (route.root === 'club') return bindClub(route);
  if (route.root === 'student') return bindStudent(route);
  return undefined;
}

function render() {
  const route = getRoute();

  if (state.user?.role === 'student' && state.user.account_status === 'pending' && route.root !== 'waiting') {
    location.hash = '#waiting';
    return;
  }

  if (route.root === 'waiting') {
    root.innerHTML = waitingView();
    return;
  }

  if (route.root === 'home') {
    root.innerHTML = landingView();
    loadLanding();
    return;
  }

  if (route.root === 'login') {
    root.innerHTML = loginView();
    return;
  }

  if (route.root === 'register') {
    root.innerHTML = registerView();
    return;
  }

  if (route.root === 'otp') {
    root.innerHTML = otpView();
    return;
  }

  if (!state.user) {
    location.hash = '#login';
    return;
  }

  if (route.root !== state.user.role) {
    location.hash = `#${state.user.role}/dashboard`;
    return;
  }

  root.innerHTML = appShell(route);
  bindPage(route).catch((err) => {
    console.error(err);
    toast(err.message, 'error');
  });
}

async function loadParticipantsTable(eventId) {
  const target = document.getElementById('participants-data');
  if (!target) return;

  target.innerHTML = '<div class="empty">Chargement…</div>';
  try {
    const data = await get('event-participants', { event_id: eventId });
    target.innerHTML = `
      <h3>${esc(data.event.title)} — ${frDate(data.event.event_date)}</h3>
      ${data.participants.length ? `
        <div class="table-wrap">
          <table>
            <thead><tr><th>Participant</th><th>Code étudiant</th><th>Ticket</th><th>Statut</th><th>Présence</th></tr></thead>
            <tbody>
              ${data.participants.map((p) => `
                <tr>
                  <td><b>${esc(p.full_name)}</b><div class="table-sub">${esc(p.email)}</div></td>
                  <td class="mono">${esc(p.student_code || '—')}</td>
                  <td class="mono">${esc(p.ticket_code)}</td>
                  <td>${pill(p.status)}</td>
                  <td>
                    ${['registered', 'attended', 'absent'].includes(p.status)
                      ? `<button class="btn ${p.status === 'attended' ? 'btn-light' : 'btn-success'} btn-sm" type="button" data-action="attendance" data-id="${p.id}" data-status="${p.status === 'attended' ? 'absent' : 'attended'}">${p.status === 'attended' ? 'Annuler présence' : 'Marquer présent'}</button>`
                      : '—'}
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      ` : empty('Aucun participant inscrit')}
    `;
  } catch (err) {
    target.innerHTML = `<div class="alert error">${esc(err.message)}</div>`;
  }
}

async function onClick(ev) {
  const sectionLink = ev.target.closest('a[href="#clubs-public"], a[href="#events-public"]');
  if (sectionLink) {
    const section = document.getElementById(sectionLink.hash.slice(1));
    if (section) {
      ev.preventDefault();
      section.scrollIntoView({ behavior: 'smooth', block: 'start' });
      return;
    }
  }

  const actionEl = ev.target.closest('[data-action]');
  if (!actionEl) return;

  const { action, id, status, category } = actionEl.dataset;

  if (action === 'toggle-menu') {
    document.getElementById('sidebar')?.classList.add('open');
    document.querySelector('.mobile-overlay')?.classList.add('show');
    return;
  }
  if (action === 'close-menu') {
    document.getElementById('sidebar')?.classList.remove('open');
    document.querySelector('.mobile-overlay')?.classList.remove('show');
    return;
  }
  if (action === 'close-modal') {
    closeModal();
    return;
  }
  if (action === 'create-club-modal') {
    openClubModal();
    return;
  }
  if (action === 'open-notifications') {
    location.hash = `#${state.user.role}/notifications`;
    return;
  }
  if (action === 'logout') {
    try {
      await post('logout', {});
    } catch {
      // Clear client session state even if server session already expired.
    }
    state.user = null;
    state.club = null;
    state.unreadNotifications = 0;
    sessionStorage.removeItem('ensaj_otp_email');
    location.hash = '#home';
    render();
    return;
  }
  if (action === 'refresh-status') {
    try {
      const me = await get('me');
      syncUserPayload(me);
      if (me.user?.account_status === 'active') {
        location.hash = '#student/dashboard';
        render();
      } else {
        toast('Ton compte est toujours en attente de validation.', 'info');
      }
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'resend-otp') {
    const email = sessionStorage.getItem('ensaj_otp_email') || '';
    try {
      const data = await post('resend-otp', { email });
      toast(data.message);
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'filter-students') {
    state.filters.students = status;
    render();
    return;
  }
  if (action === 'filter-members') {
    state.filters.members = status;
    render();
    return;
  }
  if (action === 'filter-student-memberships') {
    state.filters.studentMembership = status;
    render();
    return;
  }
  if (action === 'filter-clubs') {
    state.filters.clubCategory = category;
    render();
    return;
  }
  if (action === 'review-student') {
    if (status === 'refused') {
      openDecisionModal({
        title: 'Refuser la demande étudiante',
        description: 'Tu peux préciser un motif qui sera transmis à l’étudiant dans ses notifications.',
        endpoint: 'student-review',
        id,
        status,
        submitLabel: 'Confirmer le refus',
      });
      return;
    }
    try {
      const data = await post('student-review', { id: Number(id), status, note: '' });
      toast(data.message);
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'review-event') {
    if (status !== 'accepted') {
      openDecisionModal({
        title: 'Refuser la proposition d’événement',
        description: 'Indique éventuellement les ajustements attendus au club organisateur.',
        endpoint: 'event-review',
        id,
        status,
        submitLabel: 'Confirmer le refus',
      });
      return;
    }
    try {
      const data = await post('event-review', { id: Number(id), status, note: '' });
      toast(data.message);
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'review-event-prompt') {
    location.hash = '#admin/events';
    render();
    return;
  }
  if (action === 'toggle-club') {
    try {
      const data = await post('club-toggle', { id: Number(id), status });
      toast(data.message);
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'review-membership') {
    try {
      const data = await post('membership-review', { id: Number(id), status });
      toast(data.message);
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'request-membership') {
    openMembershipModal(Number(id));
    return;
  }
  if (action === 'cancel-membership') {
    try {
      const data = await post('membership-cancel', { id: Number(id) });
      toast(data.message);
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'register-event') {
    try {
      const data = await post('event-register', { event_id: Number(id) });
      toast(data.message);
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'show-participants') {
    location.hash = '#club/participants';
    render();
    setTimeout(() => {
      const sel = document.getElementById('participant-event');
      if (sel) {
        sel.value = id;
        sel.dispatchEvent(new Event('change'));
      }
    }, 80);
    return;
  }
  if (action === 'attendance') {
    try {
      const data = await post('attendance', { registration_id: Number(id), status });
      toast(data.message);
      document.getElementById('participant-event')?.dispatchEvent(new Event('change'));
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'remove-field-row') {
    actionEl.closest('.pole-row,.board-row,.program-step')?.remove();
    return;
  }
  if (action === 'add-pole') {
    const area = document.getElementById('club-poles');
    if (area) {
      const wrap = document.createElement('div');
      wrap.innerHTML = poleRow();
      area.append(wrap.firstElementChild);
    }
    return;
  }
  if (action === 'add-board') {
    const area = document.getElementById('club-board');
    if (area) {
      const wrap = document.createElement('div');
      wrap.innerHTML = boardRow();
      area.append(wrap.firstElementChild);
    }
    return;
  }
  if (action === 'add-program-step') {
    const area = document.getElementById('program-steps');
    if (!area) return;
    const count = area.querySelectorAll('.program-step').length + 1;
    const step = document.createElement('div');
    step.className = 'form-grid program-step';
    step.innerHTML = `
      <div class="field"><label>Étape ${count}</label><input name="program_title[]" placeholder="Description de l’étape"></div>
      <div class="field"><label>Heure</label><input type="time" name="program_time[]"></div>
    `;
    area.append(step);
    return;
  }
  if (action === 'mark-all-read') {
    try {
      await post('notification-read', { all: true });
      toast('Notifications marquées comme lues.');
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'mark-read') {
    try {
      await post('notification-read', { id: Number(id) });
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
  }
}

async function onSubmit(ev) {
  const form = ev.target.closest('form[data-form]');
  if (!form) return;
  ev.preventDefault();

  const type = form.dataset.form;
  const formData = new FormData(form);
  const payload = Object.fromEntries(formData.entries());
  const submitter = ev.submitter;
  const submitMode = submitter?.dataset.submitMode || submitter?.value || 'draft';

  const setLoading = (loading) => {
    form.querySelectorAll('button[type="submit"]').forEach((button) => {
      button.disabled = loading;
      if (loading) {
        button.dataset.oldText = button.textContent;
      } else if (button.dataset.oldText) {
        button.textContent = button.dataset.oldText;
      }
    });
  };

  try {
    setLoading(true);

    if (type === 'login') {
      const res = await post('login', { email: payload.email, password: payload.password });
      const me = await get('me');
      syncUserPayload(me);
      location.hash = (res.account_status === 'pending' && res.role === 'student')
        ? '#waiting'
        : `#${res.role}/dashboard`;
      toast('Connexion réussie.');
    } else if (type === 'register') {
      if (payload.password !== payload.password_confirm) {
        throw new Error('Les deux mots de passe ne correspondent pas.');
      }
      const res = await post('register', payload);
      sessionStorage.setItem('ensaj_otp_email', res.email);
      location.hash = '#otp';
      render();
    } else if (type === 'otp') {
      const otp = Array.from(form.querySelectorAll('.otp-boxes input')).map((input) => input.value).join('');
      if (otp.length !== 6) {
        throw new Error('Saisis les 6 chiffres du code.');
      }
      const res = await post('verify-otp', {
        email: sessionStorage.getItem('ensaj_otp_email') || '',
        otp,
      });
      toast(res.message);
      location.hash = '#login';
    } else if (type === 'create-club') {
      const res = await post('club-create', formData, true);
      closeModal();
      toast(res.message);
      location.hash = '#admin/clubs';
      render();
    } else if (type === 'review-decision') {
      const res = await post(payload.endpoint, {
        id: Number(payload.id),
        status: payload.status,
        note: payload.note || '',
      });
      closeModal();
      toast(res.message);
      render();
    } else if (type === 'membership-request') {
      const res = await post('membership-request', {
        club_id: Number(payload.club_id),
        pole: payload.pole,
        motivation: payload.motivation,
      });
      closeModal();
      toast(res.message);
      render();
    } else if (type === 'create-event') {
      const data = new FormData(form);
      data.set('submit', submitMode);
      const titles = data.getAll('program_title[]');
      const times = data.getAll('program_time[]');
      data.delete('program_title[]');
      data.delete('program_time[]');
      data.set('program', JSON.stringify(titles.map((title, idx) => ({ title, time: times[idx] || '' }))));
      const res = await post('event-create', data, true);
      toast(res.message);
      location.hash = '#club/events';
      render();
    } else if (type === 'club-profile') {
      const res = await post('club-profile', formData, true);
      const me = await get('me');
      syncUserPayload(me);
      toast(res.message);
      render();
    } else if (type === 'profile-update') {
      const res = await post('profile-update', payload);
      const me = await get('me');
      syncUserPayload(me);
      toast(res.message);
      render();
    } else if (type === 'change-password') {
      if (payload.new_password !== payload.confirm_password) {
        throw new Error('La confirmation du nouveau mot de passe est différente.');
      }
      const res = await post('change-password', payload);
      toast(res.message);
      form.reset();
    }
  } catch (err) {
    if (type === 'login' && err.data?.needs_otp) {
      sessionStorage.setItem('ensaj_otp_email', err.data.email || payload.email);
      location.hash = '#otp';
      render();
      toast(err.message, 'info');
    } else {
      toast(err.message, 'error');
      if (type === 'login') {
        const alertEl = document.getElementById('login-alert');
        if (alertEl) {
          alertEl.classList.remove('hidden');
          alertEl.textContent = err.message;
        }
      }
    }
  } finally {
    setLoading(false);
  }
}

function onInput(ev) {
  if (ev.target.id === 'table-search') {
    const query = ev.target.value.toLowerCase();
    document.querySelectorAll('#data-table tbody tr').forEach((tr) => {
      tr.classList.toggle('hidden', !tr.dataset.search?.includes(query));
    });
  }

  if (ev.target.id === 'club-search') {
    const query = ev.target.value.toLowerCase();
    document.querySelectorAll('#club-grid .club-card').forEach((card) => {
      card.classList.toggle('hidden', !card.textContent.toLowerCase().includes(query));
    });
  }

  if (ev.target.matches('.otp-boxes input')) {
    const inputs = [...document.querySelectorAll('.otp-boxes input')];
    const index = inputs.indexOf(ev.target);
    if (ev.target.value && index < inputs.length - 1) {
      inputs[index + 1].focus();
    }
  }
}

function onChange(ev) {
  if (ev.target.id === 'participant-event' && ev.target.value) {
    loadParticipantsTable(ev.target.value);
  }
}

async function boot() {
  try {
    const me = await get('me');
    syncUserPayload(me);
  } catch (err) {
    console.error(err);
  }

  if (state.user && state.user.account_status === 'pending' && state.user.role === 'student') {
    location.hash = '#waiting';
  }
  if (!location.hash) {
    location.hash = state.user ? `#${state.user.role}/dashboard` : '#home';
  }

  window.addEventListener('hashchange', render);
  document.addEventListener('click', onClick);
  document.addEventListener('submit', onSubmit);
  document.addEventListener('input', onInput);
  document.addEventListener('change', onChange);

  render();
}

boot();
