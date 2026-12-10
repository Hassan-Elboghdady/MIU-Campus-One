(function () {
  var toast = document.getElementById('toast');
  var confirmAction = null;
  var cachedItems = [];
  var cachedClaims = [];

  function showToast(message) {
    toast.textContent = message;
    toast.classList.add('show');
    window.setTimeout(function () { toast.classList.remove('show'); }, 2800);
  }

  function askForConfirmation(message, action) {
    confirmAction = action;
    document.getElementById('confirm-message').textContent = message;
    document.getElementById('confirm-modal').hidden = false;
    document.getElementById('confirm-accept').focus();
  }

  function escapeHtml(value) {
    return String(value || '').replace(/[&<>"']/g, function (character) {
      return {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[character];
    });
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

  function resetInventoryForm() {
    document.getElementById('manager-inventory-form').reset();
    document.getElementById('manager-inventory-id').value = '';
    document.getElementById('manager-inventory-form').hidden = true;
  }

  function editInventoryItem(id) {
    var item = cachedItems.find(function (entry) { return String(entry.id) === String(id); });
    if (!item) { showToast('This inventory item could not be found.'); return; }
    document.getElementById('manager-inventory-id').value = item.id;
    document.getElementById('manager-inventory-name').value = item.title || '';
    document.getElementById('manager-inventory-type').value = item.type || 'found';
    document.getElementById('manager-inventory-category').value = item.categoryLabel || item.category || '';
    document.getElementById('manager-inventory-location').value = item.building || '';
    document.getElementById('manager-inventory-date').value = item.date || '';
    document.getElementById('manager-inventory-color').value = item.color || '';
    document.getElementById('manager-inventory-details').value = item.description || '';
    document.getElementById('manager-inventory-form').hidden = false;
    document.getElementById('manager-inventory-name').focus();
  }

  function renderInventory() {
    var items = cachedItems;
    var pending = items.filter(function (item) { return item.status === 'pending'; });
    var list = document.getElementById('inventory-list');
    var allList = document.getElementById('all-inventory-list');

    if (!items.length) {
      list.innerHTML = '<p class="empty-state">No inventory items are waiting for approval.</p>';
      allList.innerHTML = '<p class="empty-state">The inventory is empty.</p>';
      return;
    }

    allList.innerHTML = items.map(function (item) {
      var status = item.status || 'pending';
      var statusLabel = status === 'approved'
        ? 'Verified'
        : status === 'handed_over'
          ? 'Handed over'
          : status === 'pending'
            ? 'Pending'
            : 'Not verified';
      var statusClass = (status === 'approved' || status === 'handed_over') ? 'badge-found' : status === 'rejected' ? 'badge-lost' : '';
      var verificationAction = status === 'handed_over'
        ? ''
        : status === 'approved'
          ? '<button class="button button-ghost" type="button" data-reject-item="' + escapeHtml(item.id) + '">Mark not verified</button>'
          : '<button class="button button-primary" type="button" data-approve-item="' + escapeHtml(item.id) + '">Mark verified</button>';
      var sourceBadge = item.source === 'report' ? '<span class="badge">Student report</span> ' : '';

      return '<article class="inventory-card">' +
        '<span class="badge badge-' + escapeHtml(item.type) + '">' + escapeHtml(item.type) + '</span> ' +
        sourceBadge +
        '<span class="badge ' + statusClass + '">' + escapeHtml(statusLabel) + '</span>' +
        '<h3>' + escapeHtml(item.title) + '</h3>' +
        '<p>' + escapeHtml(item.categoryLabel || item.category) + ' · ' + escapeHtml(item.building) + (item.color ? ' · ' + escapeHtml(item.color) : '') + '</p>' +
        '<p>' + escapeHtml(item.description || 'No additional details.') + '</p>' +
        '<p class="report-card__meta">' + escapeHtml(item.date || '') + '</p>' +
        '<div class="inventory-actions">' +
          '<button class="button button-ghost" type="button" data-edit-item="' + escapeHtml(item.id) + '">Edit</button>' +
          '<button class="button button-ghost" type="button" data-remove-item="' + escapeHtml(item.id) + '">Remove</button>' +
          verificationAction +
        '</div>' +
      '</article>';
    }).join('');

    if (!pending.length) {
      list.innerHTML = '<p class="empty-state">No inventory items are waiting for approval.</p>';
      return;
    }

    list.innerHTML = pending.map(function (item) {
      var sourceBadge = item.source === 'report' ? '<span class="badge">Student report</span> ' : '';
      return '<article class="inventory-card">' +
        '<span class="badge badge-' + escapeHtml(item.type) + '">' + escapeHtml(item.type) + '</span> ' +
        sourceBadge +
        '<span class="badge">Pending approval</span>' +
        '<h3>' + escapeHtml(item.title) + '</h3>' +
        '<p>' + escapeHtml(item.categoryLabel || item.category) + ' · ' + escapeHtml(item.building) + '</p>' +
        '<p>' + escapeHtml(item.description || 'No additional details.') + '</p>' +
        '<div class="inventory-actions">' +
          '<button class="button button-primary" type="button" data-approve-item="' + escapeHtml(item.id) + '">Approve item</button>' +
          '<button class="button button-ghost" type="button" data-reject-item="' + escapeHtml(item.id) + '">Reject item</button>' +
        '</div>' +
      '</article>';
    }).join('');
  }

  function renderClaims() {
    var pendingClaims = cachedClaims.filter(function (claim) { return claim.status === 'pending'; });
    var pendingItems = cachedItems.filter(function (item) { return item.status === 'pending'; });
    document.getElementById('pending-count').textContent = pendingClaims.length + pendingItems.length;

    var list = document.getElementById('claims-list');
    if (!cachedClaims.length) {
      list.innerHTML = '<p class="empty-state">No student claims have been submitted yet.</p>';
      return;
    }

    var statusLabels = {
      pending:   'Pending verification',
      approved:  'Pickup code issued',
      collected: 'Collected',
      rejected:  'Rejected'
    };

    list.innerHTML = cachedClaims.map(function (claim) {
      var item = cachedItems.find(function (entry) { return Number(entry.id) === Number(claim.itemId); });
      var itemApproved = item && item.status === 'approved';
      var itemCheck = itemApproved
        ? '<span class="badge badge-found">Item in inventory</span>'
        : '<span class="badge badge-lost">' + escapeHtml(
            !item ? 'Item not in inventory' :
            item.status === 'handed_over' ? 'Item handed over' :
            item.status === 'pending' ? 'Item awaiting approval' : 'Item not verified'
          ) + '</span>';

      var actions = claim.status === 'pending'
        ? '<div class="claim-controls">' +
            (itemApproved ? '<button class="button button-primary" type="button" data-approve="' + escapeHtml(claim.id) + '">Approve &amp; issue code</button>' : '') +
            '<button class="button button-ghost" type="button" data-reject="' + escapeHtml(claim.id) + '">Reject</button>' +
          '</div>'
        : '<p><strong>Final status:</strong> ' + escapeHtml(statusLabels[claim.status] || claim.status) +
            (claim.pickupCode ? ' · <strong>Pickup code:</strong> ' + escapeHtml(claim.pickupCode) : '') + '</p>';

      return '<article class="claim-card">' +
        '<div class="claim-card__header"><div>' + itemCheck +
          '<h3>' + escapeHtml(claim.itemName || (item ? item.title : 'Inventory item unavailable')) + '</h3>' +
          '<p><strong>Student:</strong> ' + escapeHtml(claim.studentName) + ' · <strong>Student ID:</strong> ' + escapeHtml(claim.studentId) +
          '<br><strong>Claimed location:</strong> ' + escapeHtml(claim.location) + '</p>' +
        '</div></div>' +
        '<div class="claim-answers">' +
          '<strong>Private identifying details</strong><p>' + escapeHtml(claim.uniqueDetails) + '</p>' +
          '<strong>What makes this item unique?</strong><p>' + escapeHtml(claim.answerOne) + '</p>' +
          '<strong>What was inside or attached?</strong><p>' + escapeHtml(claim.answerTwo) + '</p>' +
        '</div>' +
        actions +
      '</article>';
    }).join('');
  }

  function loadAllData() {
    return Promise.all([
      apiJson('/includes/lf-items-handler.php'),
      apiJson('/includes/lf-claims-handler.php')
    ]).then(function (results) {
      cachedItems = results[0].items || [];
      cachedClaims = results[1].claims || [];
      renderInventory();
      renderClaims();
    }).catch(function (error) {
      showToast(error.message || 'Could not load Lost & Found data.');
    });
  }

  function updateClaim(id, action) {
    apiJson('/includes/lf-claims-handler.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: Number(id), action: action })
    }).then(function (data) {
      showToast(data.message || (action === 'approve' ? 'Claim approved and pickup code issued.' : 'Claim rejected.'));
      return loadAllData();
    }).catch(function (error) {
      showToast(error.message || 'Could not update the claim.');
    });
  }

  function updateInventory(id, status) {
    apiJson('/includes/lf-moderate-handler.php', {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: Number(id), status: status })
    }).then(function (data) {
      showToast(data.message || (status === 'approved' ? 'Inventory item approved.' : 'Inventory item rejected.'));
      return loadAllData();
    }).catch(function (error) {
      showToast(error.message || 'Could not update inventory status.');
    });
  }

  function configureNavigation(session) {
    if (session.role === 'lost-found-manager') {
      var restrictedLogo = document.querySelector('.app-header__logo');
      var restrictedNavigation = document.querySelector('.app-nav');
      if (restrictedLogo) {
        restrictedLogo.href = 'maneger-lost-found.php';
        restrictedLogo.setAttribute('aria-label', 'Go to Lost & Found');
      }
      if (restrictedNavigation) {
        restrictedNavigation.innerHTML = '<a href="maneger-lost-found.php" class="app-nav__link" aria-current="page">Lost &amp; Found</a>';
      }
      return;
    }
    if (session.role !== 'admin') return;
    var logo = document.querySelector('.app-header__logo');
    var navigation = document.querySelector('.app-nav');
    if (logo) {
      logo.href = 'admin-panel.php';
      logo.setAttribute('aria-label', 'Go to Admin Panel');
    }
    if (navigation) {
      navigation.innerHTML =
        '<a href="admin-panel.php" class="app-nav__link">Admin Panel</a>' +
        '<a href="manager-dashboard.php" class="app-nav__link">Manager View</a>' +
        '<a href="maneger-lost-found.php" class="app-nav__link" aria-current="page">Lost &amp; Found</a>' +
        '<a href="manager-dashboard.php" class="app-nav__link">All Tasks</a>' +
        '<a href="map.php" class="app-nav__link">Campus Map</a>' +
        '<a href="emergency.php" class="app-nav__link">Emergency Map</a>';
    }
  }

  function init() {
    var session = null;
    try { session = (window.CURRENT_USER || null); } catch (error) {}
    if (!session) { window.location.replace('login.php'); return; }
    if (['manager', 'lost-found-manager', 'supervisor', 'admin'].indexOf(session.role) === -1) {
      window.location.replace('home.php');
      return;
    }
    configureNavigation(session);
    window.currentManagerName = session.name || 'Manager';
    document.getElementById('nav-initials').textContent = window.currentManagerName.trim().split(/\s+/).map(function (word) { return word[0]; }).slice(0, 2).join('').toUpperCase();
    document.getElementById('nav-user-name').textContent = window.currentManagerName;
    document.getElementById('nav-user-email').textContent = session.email || '';

    var trigger = document.getElementById('profile-trigger');
    var panel = document.getElementById('profile-panel');
    trigger.addEventListener('click', function (event) {
      event.stopPropagation();
      var open = panel.classList.toggle('is-open');
      trigger.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', function () {
      panel.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    });
    document.getElementById('logout-btn').addEventListener('click', function () {
      fetch('/includes/logout-handler.php', { method: 'POST' })
        .then(function () { window.location.replace('/views/login.php'); })
        .catch(function () { window.location.replace('/views/login.php'); });
    });

    document.getElementById('refresh-btn').addEventListener('click', loadAllData);
    document.getElementById('manager-add-item-btn').addEventListener('click', function () {
      resetInventoryForm();
      document.getElementById('manager-inventory-form').hidden = false;
      document.getElementById('manager-inventory-name').focus();
    });
    document.getElementById('manager-cancel-item-btn').addEventListener('click', resetInventoryForm);

    document.getElementById('manager-inventory-form').addEventListener('submit', function (event) {
      event.preventDefault();
      var id = document.getElementById('manager-inventory-id').value;
      var payload = {
        id: id ? Number(id) : undefined,
        source: 'inventory',
        title: document.getElementById('manager-inventory-name').value.trim(),
        type: document.getElementById('manager-inventory-type').value,
        category: document.getElementById('manager-inventory-category').value.trim(),
        color: document.getElementById('manager-inventory-color').value.trim(),
        building: document.getElementById('manager-inventory-location').value.trim(),
        date: document.getElementById('manager-inventory-date').value,
        description: document.getElementById('manager-inventory-details').value.trim()
      };

      apiJson('/includes/lf-items-handler.php', {
        method: id ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      }).then(function (data) {
        resetInventoryForm();
        showToast(data.message || (id ? 'Inventory item updated.' : 'Inventory item added.'));
        return loadAllData();
      }).catch(function (error) {
        showToast(error.message || 'Could not save inventory item.');
      });
    });

    document.querySelectorAll('[data-manager-view]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        document.querySelectorAll('[data-manager-view]').forEach(function (other) {
          other.classList.toggle('is-active', other === tab);
        });
        document.querySelectorAll('[data-manager-panel]').forEach(function (p) {
          p.hidden = p.dataset.managerPanel !== tab.dataset.managerView;
        });
      });
    });

    function handleInventoryDecision(event) {
      var approveId = event.target.dataset.approveItem;
      var rejectId = event.target.dataset.rejectItem;
      var editId = event.target.dataset.editItem;
      var removeId = event.target.dataset.removeItem;

      if (editId) { editInventoryItem(editId); return; }
      if (removeId) {
        askForConfirmation('Remove this item from the shared inventory? Staff and students will no longer see it.', function () {
          apiJson('/includes/lf-items-handler.php?id=' + encodeURIComponent(removeId), {
            method: 'DELETE'
          }).then(function (data) {
            showToast(data.message || 'Inventory item removed.');
            return loadAllData();
          }).catch(function (error) {
            showToast(error.message || 'Could not remove inventory item.');
          });
        });
        return;
      }
      if (approveId) {
        updateInventory(approveId, 'approved');
      } else if (rejectId) {
        askForConfirmation('This item will be marked as not verified and will no longer be available for student claims.', function () {
          updateInventory(rejectId, 'rejected');
        });
      }
    }

    document.getElementById('inventory-list').addEventListener('click', handleInventoryDecision);
    document.getElementById('all-inventory-list').addEventListener('click', handleInventoryDecision);

    document.getElementById('claims-list').addEventListener('click', function (event) {
      var approveId = event.target.dataset.approve;
      var rejectId = event.target.dataset.reject;
      if (approveId) {
        var claim = cachedClaims.find(function (entry) { return String(entry.id) === String(approveId); });
        var item = claim && cachedItems.find(function (entry) { return Number(entry.id) === Number(claim.itemId); });
        if (!claim || !item || item.status !== 'approved') {
          showToast('Approval blocked: the item must be approved in inventory first.');
          loadAllData();
          return;
        }
        updateClaim(approveId, 'approve');
      } else if (rejectId) {
        askForConfirmation('Reject this student claim? The student will not receive a pickup code.', function () {
          updateClaim(rejectId, 'reject');
        });
      }
    });

    loadAllData();
  }

  document.getElementById('confirm-cancel').addEventListener('click', function () {
    document.getElementById('confirm-modal').hidden = true;
    confirmAction = null;
  });
  document.getElementById('confirm-accept').addEventListener('click', function () {
    var action = confirmAction;
    document.getElementById('confirm-modal').hidden = true;
    confirmAction = null;
    if (action) action();
  });
  document.getElementById('confirm-modal').addEventListener('click', function (event) {
    if (event.target.id === 'confirm-modal') document.getElementById('confirm-cancel').click();
  });

  window.addEventListener('focus', loadAllData);
  document.addEventListener('DOMContentLoaded', init);
}());
