/**
 * reports-service.js
 * API client for campus maintenance reports & comments (PHP + PostgreSQL).
 */

export const STATUSES = Object.freeze({
  SUBMITTED:   'submitted',
  ASSIGNED:    'assigned',
  IN_PROGRESS: 'in_progress',
  ON_HOLD:     'on_hold',
  RESOLVED:    'resolved',
  CLOSED:      'closed',
  REJECTED:    'rejected',
});

export const BUILDINGS = ['Building R', 'Building N', 'MAIN', 'Building P', 'Building S'];

async function parseJsonResponse(res, fallbackMsg) {
  let payload = null;
  try {
    payload = await res.json();
  } catch {
    throw new Error(fallbackMsg);
  }
  if (!res.ok || !payload?.success) {
    throw new Error(payload?.error || fallbackMsg);
  }
  return payload;
}

export async function getMyReports(status = '') {
  const params = new URLSearchParams();
  if (status && status !== 'all') {
    params.set('status', status);
  }
  const qs = params.toString();
  const res = await fetch('/includes/reports-handler.php' + (qs ? `?${qs}` : ''), {
    credentials: 'same-origin',
  });
  const data = await parseJsonResponse(res, 'Could not load reports.');
  return data.reports || [];
}

export async function getReportById(id) {
  const params = new URLSearchParams({ id: String(id || '') });
  const res = await fetch(`/includes/reports-handler.php?${params.toString()}`, {
    credentials: 'same-origin',
  });
  if (res.status === 404) {
    return null;
  }
  const data = await parseJsonResponse(res, 'Could not load report details.');
  return data.report || null;
}

export async function createReport(data) {
  const formData = new FormData();
  formData.append('title', data.title || '');
  formData.append('description', data.description || '');
  formData.append('building', data.building || '');
  formData.append('room', data.room || '');
  if (data.floor) {
    formData.append('floor', data.floor);
  }
  formData.append('category', data.category || 'auto');
  if (data.priority) {
    formData.append('priority', data.priority);
  }

  const files = Array.isArray(data.files) ? data.files : [];
  files.forEach((file) => {
    if (file instanceof Blob) {
      formData.append('images[]', file, file.name || 'report-image.jpg');
    }
  });

  const res = await fetch('/includes/reports-handler.php', {
    method: 'POST',
    body: formData,
    credentials: 'same-origin',
  });
  const payload = await parseJsonResponse(res, 'Could not submit report. Please try again.');
  return payload.report;
}

export async function deleteReport(id) {
  const params = new URLSearchParams({ id: String(id || '') });
  const res = await fetch(`/includes/reports-handler.php?${params.toString()}`, {
    method: 'DELETE',
    credentials: 'same-origin',
  });
  await parseJsonResponse(res, 'Could not delete report.');
  return true;
}

export async function getReportComments(reportId) {
  const params = new URLSearchParams({ report_id: String(reportId || '') });
  const res = await fetch(`/includes/report-comments-handler.php?${params.toString()}`, {
    credentials: 'same-origin',
  });
  const data = await parseJsonResponse(res, 'Could not load comments.');
  return data.comments || [];
}

export async function addReportComment(reportId, message) {
  const res = await fetch('/includes/report-comments-handler.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ report_id: reportId, message }),
    credentials: 'same-origin',
  });
  const data = await parseJsonResponse(res, 'Could not post comment.');
  return data.comment;
}
