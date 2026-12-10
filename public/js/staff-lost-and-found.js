(function () {
  var toast = document.getElementById('toast');
  var currentUser = null;
  var cachedItems = [];
  var cachedClaims = [];

  function showToast(message) {
    toast.textContent = message;
    toast.classList.add('show');
    window.setTimeout(function () { toast.classList.remove('show'); }, 2800);
  }

  function escapeHtml(value) {
    return String(value || '').replace(/[&<>"']/g, function (char) {
      return {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[char];
    });
  }

  function formatDate(value) {
    if (!value) return 'No date';
    var normalized = String(value).length === 10 ? value + 'T00:00:00' : String(value).replace(' ', 'T');
    var dt = new Date(normalized);
    return isNaN(dt.getTime()) ? String(value) : dt.toLocaleDateString();
  }

  function apiJson(url, options) {
    return fetch(url, Object.assign({ credentials: 'same-origin' }, options || {}))
      .then(function (res) {
        return res.json().catch(function () { return null; }).then(function (data) {
          if (!res.ok || !data || data.success === false) {
            throw new Error((data && data.error) || ('Request failed (' + res.status + ').'));
          }
          return data;
        });
      });
  }

  function itemStatusBadge(status) {
    var map = {
      pending:     { label: 'Pending approval', cls: '' },
      approved:    { label: 'Verified',         cls: 'badge-found' },
      rejected:    { label: 'Not verified',     cls: 'badge-lost' },
      handed_over: { label: 'Handed over',      cls: 'badge-found' },
      claimed:     { label: 'Claimed',          cls: '' },
      expired:     { label: 'Expired',          cls: 'badge-lost' }
    };
    return map[status] || { label: status || 'Open', cls: '' };
  }

  function claimStatusLabel(status) {
    var map = {
      pending:   'Pending verification',
      approved:  'Pickup code issued',
      collected: 'Collected',
      rejected:  'Rejected'
    };
    return map[status] || status || 'Unknown';
  }

  function renderReports() {
    var filter = document.getElementById('report-filter').value;
    var allReports = cachedItems.filter(function (item) { return item.source === 'report'; });
    var reports = allReports.filter(function (report) { return filter === 'all' || report.type === filter; });
    document.getElementById('report-count').textContent = allReports.length;

    document.getElementById('reports-list').innerHTML = reports.length ? reports.map(function (report) {
      var badge = itemStatusBadge(report.status);
      var photoHtml = (report.photos && report.photos.length)
        ? '<img src="' + escapeHtml(report.photos[0]) + '" alt="' + escapeHtml(report.title) + '" style="width:72px;height:72px;object-fit:cover;border-radius:8px;margin-top:8px;">'
        : '';
      var moderateActions = report.status === 'pending'
        ? '<div class="inventory-actions" style="margin-top:8px;">' +
            '<button class="button button-primary" data-moderate-id="' + escapeHtml(report.id) + '" data-moderate-status="approved" type="button">Approve</button>' +
            '<button class="button button-ghost" data-moderate-id="' + escapeHtml(report.id) + '" data-moderate-status="rejected" type="button">Reject</button>' +
          '</div>'
        : '';
      return '<article class="report-card"><div>' +
        '<span class="badge badge-' + escapeHtml(report.type) + '">' + escapeHtml(report.type) + ' form</span> ' +
        '<span class="badge ' + badge.cls + '">' + escapeHtml(badge.label) + '</span>' +
        '<h3>' + escapeHtml(report.title) + '</h3>' +
        '<p>' + escapeHtml(report.description || 'No additional details.') + '</p>' +
        '<div class="report-card__meta">' + escapeHtml(report.categoryLabel || report.category) + ' · ' + escapeHtml(report.building) + (report.color ? ' · ' + escapeHtml(report.color) : '') + ' · ' + escapeHtml(formatDate(report.date)) + '</div>' +
        '<p class="report-card__student">Submitted by: ' + escapeHtml(report.submitterName || 'Unknown student') + (report.submitterEmail ? ' · ' + escapeHtml(report.submitterEmail) : '') + '</p>' +
        photoHtml +
        moderateActions +
      '</div></article>';
    }).join('') : '<p class="empty-state">No student reports match this filter.</p>';
  }

  function renderInventory() {
    var items = cachedItems.filter(function (item) { return item.source === 'inventory'; });
    document.getElementById('inventory-list').innerHTML = items.length ? items.map(function (item) {
      var badge = itemStatusBadge(item.status);
      return '<article class="inventory-card">' +
        '<span class="badge badge-' + escapeHtml(item.type) + '">' + escapeHtml(item.type) + '</span> ' +
        '<span class="badge ' + badge.cls + '">' + escapeHtml(badge.label) + '</span>' +
        '<h3>' + escapeHtml(item.title) + '</h3>' +
        '<p>' + escapeHtml(item.categoryLabel || item.category) + ' · ' + escapeHtml(item.building) + (item.color ? ' · ' + escapeHtml(item.color) : '') + '</p>' +
        '<p>' + escapeHtml(item.description || 'No additional details.') + '</p>' +
        '<p class="report-card__meta">' + escapeHtml(formatDate(item.date)) + '</p>' +
        '<div class="inventory-actions">' +
          '<button class="button button-ghost" data-edit="' + escapeHtml(item.id) + '" type="button">Edit</button>' +
          '<button class="button button-ghost" data-remove="' + escapeHtml(item.id) + '" type="button">Remove</button>' +
        '</div>' +
      '</article>';
    }).join('') : '<p class="empty-state">Inventory is empty. Add an item to get started.</p>';
  }

  function renderClaims() {
    var list = document.getElementById('claims-list');
    list.innerHTML = cachedClaims.length ? cachedClaims.map(function (claim) {
      var statusLabel = claimStatusLabel(claim.status);
      var code = claim.pickupCode
        ? '<div class="claim-code">Pickup code: ' + escapeHtml(claim.pickupCode) + '<br><small>Expires ' + escapeHtml(formatDate(claim.codeExpiresAt)) + '</small></div>'
        : '';
      var actions = claim.status === 'pending'
        ? '<p class="claim-review-note"><strong>Pending manager verification.</strong> The manager will approve or reject this claim and issue the pickup code.</p>'
        : claim.status === 'approved'
          ? '<div class="claim-controls">' +
              '<input data-student-id="' + escapeHtml(claim.id) + '" placeholder="Confirm student ID">' +
              '<input data-pickup-code="' + escapeHtml(claim.id) + '" placeholder="Enter pickup code">' +
              '<button class="button button-primary" data-collect="' + escapeHtml(claim.id) + '" type="button">Mark collected</button>' +
            '</div>'
          : '<p><strong>Final status:</strong> ' + escapeHtml(statusLabel) + '</p>';

      return '<article class="claim-card">' +
        '<div class="claim-card__header"><div>' +
          '<span class="badge">' + escapeHtml(statusLabel) + '</span>' +
          '<h3>' + escapeHtml(claim.itemName || 'Inventory item') + '</h3>' +
          '<p><strong>Claimant:</strong> ' + escapeHtml(claim.studentName || 'Unknown student') + ' · ' + escapeHtml(claim.studentEmail || 'No email') +
          '<br><strong>Student ID:</strong> ' + escapeHtml(claim.studentId) + ' · <strong>Lost at:</strong> ' + escapeHtml(claim.location) + '</p>' +
        '</div>' + code + '</div>' +
        '<div class="claim-answers">' +
          '<strong>Private details provided</strong><p>' + escapeHtml(claim.uniqueDetails) + '</p>' +
          '<strong>What makes it unique?</strong><p>' + escapeHtml(claim.answerOne) + '</p>' +
          '<strong>What was inside or attached?</strong><p>' + escapeHtml(claim.answerTwo) + '</p>' +
        '</div>' +
        actions +
      '</article>';
    }).join('') : '<p class="empty-state">No claims have been submitted yet.</p>';
  }

  function loadAllData() {
    return Promise.all([
      apiJson('/includes/lf-items-handler.php'),
      apiJson('/includes/lf-claims-handler.php')
    ]).then(function (results) {
      cachedItems = results[0].items || [];
      cachedClaims = results[1].claims || [];
      renderReports();
      renderInventory();
      renderClaims();
    }).catch(function (error) {
      showToast(error.message || 'Could not load Lost & Found data.');
    });
  }

  function resetForm() {
    document.getElementById('inventory-form').reset();
    document.getElementById('inventory-id').value = '';
    document.getElementById('inventory-form').hidden = true;
  }

  function editItem(id) {
    var item = cachedItems.find(function (entry) { return String(entry.id) === String(id); });
    if (!item) return;
    document.getElementById('inventory-id').value = item.id;
    document.getElementById('inventory-name').value = item.title || '';
    document.getElementById('inventory-type').value = item.type || 'found';
    document.getElementById('inventory-category').value = item.categoryLabel || item.category || '';
    document.getElementById('inventory-color').value = item.color || '';
    document.getElementById('inventory-location').value = item.building || '';
    document.getElementById('inventory-date').value = item.date || '';
    document.getElementById('inventory-details').value = item.description || '';
    document.getElementById('inventory-form').hidden = false;
    document.getElementById('inventory-name').focus();
  }

  function init() {
    try { currentUser = (window.CURRENT_USER || null); } catch (error) { currentUser = null; }
    if (!currentUser || ['admin', 'lost-found-staff'].indexOf(currentUser.role) === -1) {
      window.location.replace('login.php');
      return;
    }

    document.getElementById('nav-user-name').textContent = currentUser.name || '';
    document.getElementById('nav-user-email').textContent = currentUser.email || '';

    document.querySelectorAll('[data-view]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        document.querySelectorAll('[data-view]').forEach(function (other) {
          other.classList.toggle('is-active', other === tab);
        });
        document.querySelectorAll('[data-panel]').forEach(function (panel) {
          panel.hidden = panel.dataset.panel !== tab.dataset.view;
        });
      });
    });

    document.getElementById('report-filter').addEventListener('change', renderReports);

    document.getElementById('reports-list').addEventListener('click', function (event) {
      var id = event.target.dataset.moderateId;
      var status = event.target.dataset.moderateStatus;
      if (!id || !status) return;
      apiJson('/includes/lf-moderate-handler.php', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: Number(id), status: status })
      }).then(function (data) {
        showToast(data.message || 'Report updated.');
        return loadAllData();
      }).catch(function (error) {
        showToast(error.message || 'Could not update report.');
      });
    });

    document.getElementById('add-item-btn').addEventListener('click', function () {
      resetForm();
      document.getElementById('inventory-form').hidden = false;
      document.getElementById('inventory-name').focus();
    });
    document.getElementById('cancel-item-btn').addEventListener('click', resetForm);

    document.getElementById('inventory-form').addEventListener('submit', function (event) {
      event.preventDefault();
      var id = document.getElementById('inventory-id').value;
      var payload = {
        id: id ? Number(id) : undefined,
        source: 'inventory',
        title: document.getElementById('inventory-name').value.trim(),
        type: document.getElementById('inventory-type').value,
        category: document.getElementById('inventory-category').value.trim(),
        color: document.getElementById('inventory-color').value.trim(),
        building: document.getElementById('inventory-location').value.trim(),
        date: document.getElementById('inventory-date').value,
        description: document.getElementById('inventory-details').value.trim()
      };

      apiJson('/includes/lf-items-handler.php', {
        method: id ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      }).then(function (data) {
        resetForm();
        showToast(data.message || (id ? 'Inventory item updated.' : 'Item saved.'));
        return loadAllData();
      }).catch(function (error) {
        showToast(error.message || 'Could not save inventory item.');
      });
    });

    document.getElementById('inventory-list').addEventListener('click', function (event) {
      var edit = event.target.dataset.edit;
      var remove = event.target.dataset.remove;
      if (edit) {
        editItem(edit);
        return;
      }
      if (remove && window.confirm('Remove this inventory item?')) {
        apiJson('/includes/lf-items-handler.php?id=' + encodeURIComponent(remove), {
          method: 'DELETE'
        }).then(function (data) {
          showToast(data.message || 'Inventory item removed.');
          return loadAllData();
        }).catch(function (error) {
          showToast(error.message || 'Could not remove inventory item.');
        });
      }
    });

    document.getElementById('claims-list').addEventListener('click', function (event) {
      var id = event.target.dataset.collect;
      if (!id) return;
      var studentId = document.querySelector('[data-student-id="' + id + '"]').value.trim();
      var pickupCode = document.querySelector('[data-pickup-code="' + id + '"]').value.trim().toUpperCase();
      if (!studentId || !pickupCode) {
        showToast('Enter both the student ID and pickup code.');
        return;
      }
      apiJson('/includes/lf-claims-handler.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id: Number(id),
          action: 'collect',
          studentId: studentId,
          pickupCode: pickupCode
        })
      }).then(function (data) {
        showToast(data.message || 'Claim status updated.');
        return loadAllData();
      }).catch(function (error) {
        showToast(error.message || 'Could not mark item as collected.');
      });
    });

    document.getElementById('profile-trigger').addEventListener('click', function () {
      var panel = document.getElementById('profile-panel');
      var open = panel.classList.toggle('is-open');
      this.setAttribute('aria-expanded', String(open));
    });

    document.getElementById('logout-btn').addEventListener('click', function () {
      fetch('/includes/logout-handler.php', { method: 'POST' })
        .then(function () { window.location.replace('/views/login.php'); })
        .catch(function () { window.location.replace('/views/login.php'); });
    });

    loadAllData();
  }

  window.addEventListener('focus', function () {
    if (currentUser) loadAllData();
  });

  document.addEventListener('DOMContentLoaded', init);
}());
