const usersBody = document.querySelector('#usersBody');
const eventsBody = document.querySelector('#eventsBody');
const toast = document.querySelector('#toast');
const healthStatus = document.querySelector('#healthStatus');
const activeCount = document.querySelector('#activeCount');
const vacationCount = document.querySelector('#vacationCount');
const offboardCount = document.querySelector('#offboardCount');
const eventCount = document.querySelector('#eventCount');

function showToast(message) {
  toast.textContent = message;
  toast.hidden = false;
  window.clearTimeout(showToast.timer);
  showToast.timer = window.setTimeout(() => {
    toast.hidden = true;
  }, 3500);
}

async function api(path, options = {}) {
  const response = await fetch(path, {
    headers: { 'Content-Type': 'application/json' },
    ...options
  });

  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new Error(data.message || 'Error de API');
  }
  return data;
}

function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleDateString('es-CO');
}

function formatDateTime(value) {
  if (!value) return '-';
  return new Date(value).toLocaleString('es-CO');
}

function badge(value) {
  return `<span class="badge ${value}">${value}</span>`;
}

function renderMetrics(users, events) {
  activeCount.textContent = users.filter((user) => user.status === 'ACTIVO').length;
  vacationCount.textContent = users.filter((user) => user.status === 'VACACIONES').length;
  offboardCount.textContent = users.filter((user) => user.status === 'BAJA').length;
  eventCount.textContent = events.length;
}

function renderUsers(users) {
  if (users.length === 0) {
    usersBody.innerHTML = '<tr><td colspan="7" class="muted">No hay empleados registrados.</td></tr>';
    return;
  }

  usersBody.innerHTML = users.map((user) => {
    const disabled = user.status === 'BAJA' ? 'disabled' : '';
    return `
      <tr>
        <td class="user-cell">
          <strong>${user.username}</strong>
          <span>AD ID ${user.id}${user.paylab_user_id ? ` · PayLab ID ${user.paylab_user_id}` : ' · Sin vinculo PayLab'}</span>
        </td>
        <td>${user.full_name}</td>
        <td>${user.email}</td>
        <td>${badge(user.role)}</td>
        <td>${badge(user.status)}</td>
        <td>
          <div class="date-list">
            <div><span>Vacaciones:</span> ${formatDate(user.vacation_end_date)}</div>
            <div><span>Baja:</span> ${formatDate(user.offboarding_date)}</div>
            <div><span>Eliminar:</span> ${formatDateTime(user.deletion_scheduled_at)}</div>
          </div>
        </td>
        <td>
          <div class="row-actions">
            <input class="date-box" type="date" id="vacation-${user.id}" ${disabled}>
            <button type="button" data-action="vacation" data-id="${user.id}" ${disabled}>Vacaciones</button>
            <button type="button" class="secondary" data-action="active" data-id="${user.id}">Activar</button>
            <button type="button" class="danger" data-action="offboard" data-id="${user.id}" ${disabled}>Baja</button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

function renderEvents(events) {
  if (events.length === 0) {
    eventsBody.innerHTML = '<tr><td colspan="5" class="muted">Sin eventos de auditoria.</td></tr>';
    return;
  }

  eventsBody.innerHTML = events.map((event) => `
    <tr>
      <td>${formatDateTime(event.created_at)}</td>
      <td>${event.username || 'Empleado eliminado'}</td>
      <td>${event.previous_status || '-'} -> ${event.new_status}</td>
      <td>${badge(event.operation_result)}</td>
      <td>
        <div>${event.reason || '-'}</div>
        <div class="muted">${event.operation_message || ''}</div>
      </td>
    </tr>
  `).join('');
}

async function loadAll() {
  const [users, events] = await Promise.all([
    api('/api/users'),
    api('/api/policy-events')
  ]);

  renderUsers(users);
  renderEvents(events);
  renderMetrics(users, events);
}

async function checkHealth() {
  try {
    await api('/api/health');
    healthStatus.textContent = 'BD conectada';
    healthStatus.className = 'status ok';
  } catch (error) {
    healthStatus.textContent = 'BD sin conexion';
    healthStatus.className = 'status error';
  }
}

document.querySelector('#createUserForm').addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = new FormData(event.currentTarget);

  try {
    await api('/api/users', {
      method: 'POST',
      body: JSON.stringify({
        username: form.get('username'),
        fullName: form.get('fullName'),
        email: form.get('email'),
        role: form.get('role')
      })
    });

    event.currentTarget.reset();
    showToast('Empleado creado');
    await loadAll();
  } catch (error) {
    showToast(error.message);
  }
});

usersBody.addEventListener('click', async (event) => {
  const button = event.target.closest('button[data-action]');
  if (!button) return;

  const employeeId = Number(button.dataset.id);
  const action = button.dataset.action;
  const body = { employeeId, reason: 'Accion ejecutada desde panel RRHH' };

  if (action === 'vacation') {
    const vacationEndDate = document.querySelector(`#vacation-${employeeId}`).value;
    if (!vacationEndDate) {
      showToast('Selecciona fecha fin de vacaciones');
      return;
    }
    body.newStatus = 'VACACIONES';
    body.vacationEndDate = vacationEndDate;
  }

  if (action === 'active') {
    body.newStatus = 'ACTIVO';
  }

  if (action === 'offboard') {
    body.newStatus = 'BAJA';
    body.reason = 'Baja laboral desde panel RRHH';
  }

  try {
    const result = await api('/api/policies/apply', {
      method: 'POST',
      body: JSON.stringify(body)
    });

    showToast(result.adResult?.message || result.message);
    await loadAll();
  } catch (error) {
    showToast(error.message);
  }
});

document.querySelector('#refreshBtn').addEventListener('click', () => {
  loadAll().catch((error) => showToast(error.message));
});

checkHealth();
loadAll().catch((error) => showToast(error.message));
