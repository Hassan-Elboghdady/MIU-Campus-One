const app = document.querySelector("#app");
const toast = document.querySelector("#toast");

let reportType = new URLSearchParams(window.location.search).get("type") === "found" ? "found" : "lost";
let prefillItemName = new URLSearchParams(window.location.search).get("item") || "";

function showToast(message) {
  toast.textContent = message;
  toast.classList.add("show");
  window.setTimeout(() => toast.classList.remove("show"), 2800);
}

function escapeHtml(value) {
  return String(value || "").replace(/[&<>"']/g, character => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
  }[character]));
}

function cloneTemplate(id) {
  return document.querySelector(`#${id}`).content.cloneNode(true);
}

async function apiJson(url, options = {}) {
  const res = await fetch(url, { credentials: "same-origin", ...options });
  let data = null;
  try {
    data = await res.json();
  } catch (e) {
    throw new Error("Unexpected server response.");
  }
  if (!res.ok || !data || data.success === false) {
    throw new Error((data && data.error) || `Request failed (${res.status}).`);
  }
  return data;
}

/* ── Hash-based navigation ── */
function navigate(hash) {
  window.location.hash = hash;
}

function getRoute() {
  const hash = window.location.hash.replace("#", "");
  if (hash === "claim") return "claim";
  if (hash === "my-claims") return "my-claims";
  if (hash === "browse") return "browse";
  return "new";
}

function formatDisplayDate(value) {
  if (!value) return "Not available";
  const normalized = String(value).length === 10 ? `${value}T00:00:00` : String(value).replace(" ", "T");
  const dt = new Date(normalized);
  return Number.isNaN(dt.getTime()) ? String(value) : dt.toLocaleDateString();
}

function categoryPhotoClass(category) {
  const key = String(category || "").toLowerCase();
  if (key === "phone" || key === "laptop" || key === "electronics") return "browse-photo-phone";
  if (key === "wallet" || key === "id card" || key === "id_card" || key === "documents") return "browse-photo-wallet";
  if (key === "bag" || key === "bags" || key === "clothes" || key === "clothing") return "browse-photo-blue";
  return "browse-photo-watch";
}

function renderNew() {
  app.replaceChildren(cloneTemplate("new-view-template"));

  const title       = document.querySelector("[data-title]");
  const dateLabel   = document.querySelector("[data-date-label]");
  const securityRow = document.querySelector(".security-row");
  const itemInput   = document.querySelector("#item-name");

  title.textContent = reportType === "found" ? "Report a found item." : "Report a lost item.";
  dateLabel.firstChild.textContent = `Date ${reportType} `;
  if (prefillItemName) {
    itemInput.value = prefillItemName;
    prefillItemName = "";
  }

  document.querySelectorAll("[data-type]").forEach(button => {
    button.classList.toggle("selected", button.dataset.type === reportType);
    button.addEventListener("click", () => {
      reportType = button.dataset.type;
      renderNew();
    });
  });

  document.querySelectorAll("[data-route='browse']").forEach(btn => {
    btn.addEventListener("click", () => navigate("browse"));
  });
  document.querySelectorAll("[data-route='claim']").forEach(btn => {
    btn.addEventListener("click", () => navigate("claim"));
  });
  document.querySelectorAll("[data-route='my-claims']").forEach(btn => {
    btn.addEventListener("click", () => navigate("my-claims"));
  });

  securityRow.hidden = reportType !== "found";
  document.querySelector("#report-form").addEventListener("submit", handleReportSubmit);
  document.querySelector("#photo").addEventListener("change", handlePhotoChange);
}

async function renderMyClaims() {
  app.replaceChildren(cloneTemplate("claims-status-template"));
  const backLink = app.querySelector(".back-link");
  if (backLink) backLink.addEventListener("click", event => { event.preventDefault(); navigate("new"); });

  const list = document.querySelector("[data-my-claims]");
  list.innerHTML = '<p class="empty-state">Loading your claims...</p>';

  let claims = [];
  try {
    const data = await apiJson("/includes/lf-claims-handler.php");
    claims = data.claims || [];
  } catch (error) {
    list.innerHTML = `<p class="empty-state">${escapeHtml(error.message || "Could not load your claim status.")}</p>`;
    return;
  }

  if (getRoute() !== "my-claims") return;

  if (!claims.length) {
    list.innerHTML = '<p class="empty-state">You have not submitted any claims yet.</p>';
    return;
  }

  const statusLabels = {
    pending: "Pending verification",
    approved: "Pickup code issued",
    collected: "Collected",
    rejected: "Rejected"
  };

  list.innerHTML = claims.map(claim => {
    const rawStatus = String(claim.status || "pending").toLowerCase();
    const label = statusLabels[rawStatus] || claim.status;
    const approved = rawStatus === "approved";
    const collected = rawStatus === "collected";
    const rejected = rawStatus === "rejected";
    const statusClass = approved
      ? "status-approved"
      : rejected
        ? "status-rejected"
        : collected
          ? "status-collected"
          : "status-pending";

    const details = approved
      ? `<div class="pickup-ticket">
           <p class="eyebrow">Ready for pickup</p>
           <strong class="pickup-code">${escapeHtml(claim.pickupCode)}</strong>
           <p><strong>Pickup location:</strong> Lost &amp; Found room</p>
           <p><strong>Bring:</strong> Your university student ID and this pickup code.</p>
           <p><strong>Code expires:</strong> ${escapeHtml(formatDisplayDate(claim.codeExpiresAt))}</p>
         </div>`
      : collected
        ? '<div class="claim-status-message success">Item collected successfully.</div>'
        : rejected
          ? '<div class="claim-status-message rejected">This claim was not approved. Please contact Lost &amp; Found staff for more information.</div>'
          : '<div class="claim-status-message pending">Staff is reviewing your answers and student ID. Keep checking this page for an update.</div>';

    return `
      <article class="claim-status-card">
        <div class="claim-status-card__top">
          <div>
            <span class="claim-status ${statusClass}">${escapeHtml(label)}</span>
            <h2>${escapeHtml(claim.itemName || "Inventory item")}</h2>
            <p>Submitted ${escapeHtml(formatDisplayDate(claim.createdAt))}</p>
          </div>
          ${approved ? '<span aria-label="Pickup ready">✓</span>' : ""}
        </div>
        ${details}
      </article>`;
  }).join("");
}

async function renderClaim() {
  app.replaceChildren(cloneTemplate("claim-view-template"));
  const backLink = app.querySelector(".back-link");
  if (backLink) backLink.addEventListener("click", event => { event.preventDefault(); navigate("new"); });

  const itemSelect = document.querySelector("#claim-item");
  const studentIdInput = document.querySelector("#claim-student-id");
  const session = window.CURRENT_USER || null;
  if (session && session.student_id && studentIdInput && !studentIdInput.value) {
    studentIdInput.value = session.student_id;
  }

  itemSelect.innerHTML = '<option value="">Loading found items...</option>';
  itemSelect.disabled = true;

  try {
    const data = await apiJson("/includes/lf-items-handler.php?type=found");
    if (getRoute() !== "claim") return;
    const claimableItems = (data.items || []).filter(item => item.status === "approved");

    if (!claimableItems.length) {
      itemSelect.innerHTML = '<option value="">No found items are currently available</option>';
      itemSelect.disabled = true;
    } else {
      itemSelect.disabled = false;
      itemSelect.innerHTML = '<option value="">Select the item you recognize</option>' +
        claimableItems.map(item => {
          const color = item.color ? `, ${item.color}` : "";
          const description = item.description ? ` — ${item.description}` : "";
          return `<option value="${escapeHtml(item.id)}">${escapeHtml(item.title)}${escapeHtml(color)}${escapeHtml(description)}</option>`;
        }).join("");
    }
  } catch (error) {
    itemSelect.innerHTML = '<option value="">Could not load found items</option>';
    showToast(error.message || "Could not load the inventory.");
  }

  const formEl = document.querySelector("#claim-form");
  formEl.addEventListener("submit", async event => {
    event.preventDefault();
    const studentId = String(new FormData(formEl).get("studentId") || "").trim();
    if (!/^\d{4}-\d{5}$/.test(studentId)) {
      studentIdInput.setCustomValidity("Student ID must contain 4 digits, a hyphen, and 5 digits (for example, 2022-00001).");
      studentIdInput.reportValidity();
      studentIdInput.focus();
      return;
    }
    studentIdInput.setCustomValidity("");
    if (!formEl.reportValidity()) return;

    const form = new FormData(formEl);
    const submitBtn = formEl.querySelector("button[type='submit']");
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = "Submitting...";

    try {
      await apiJson("/includes/lf-claims-handler.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          itemId: form.get("itemId"),
          studentId,
          location: form.get("location"),
          uniqueDetails: form.get("uniqueDetails"),
          answerOne: form.get("answerOne"),
          answerTwo: form.get("answerTwo")
        })
      });

      app.innerHTML = `
        <div class="match-panel claim-success">
          <p class="eyebrow">Claim submitted</p>
          <h2>Staff will review your answers.</h2>
          <p class="lead">If your answers match, Lost &amp; Found staff will issue a one-time pickup code. Bring your student ID when you collect the item.</p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
            <button class="button button-primary" type="button" id="claim-view-status">View my claims</button>
            <button class="button button-ghost" type="button" id="claim-done">Back to Lost &amp; Found</button>
          </div>
        </div>`;
      document.querySelector("#claim-view-status").addEventListener("click", () => navigate("my-claims"));
      document.querySelector("#claim-done").addEventListener("click", () => navigate("new"));
    } catch (error) {
      showToast(error.message || "Could not send your claim. Please try again.");
      submitBtn.disabled = false;
      submitBtn.textContent = originalText;
    }
  });
}

async function handleReportSubmit(event) {
  event.preventDefault();
  const formEl = event.currentTarget;
  if (!formEl.reportValidity()) return;

  const submitBtn = formEl.querySelector("button[type='submit']");
  const originalText = submitBtn.textContent;
  submitBtn.disabled = true;
  submitBtn.textContent = "Submitting...";

  const formData = new FormData(formEl);
  formData.set("type", reportType);
  formData.set("source", "report");

  try {
    const data = await apiJson("/includes/lf-items-handler.php", {
      method: "POST",
      body: formData
    });
    formEl.reset();
    const photoStrong = formEl.querySelector(".photo-copy strong");
    if (photoStrong) photoStrong.textContent = "Click to upload or drag a photo";
    showToast(data.message || "Report submitted successfully.");
  } catch (error) {
    showToast(error.message || "Could not save your report. Please try again.");
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = originalText;
  }
}

function handlePhotoChange(event) {
  if (event.target.files[0]) {
    document.querySelector(".photo-copy strong").textContent = event.target.files[0].name;
  }
}

function createBrowseCard(item) {
  const card  = document.querySelector("#browse-card-template").content.cloneNode(true);
  const root  = card.querySelector(".lost-card");
  const photo = card.querySelector("[data-photo]");

  const categoryLabel = item.categoryLabel || item.category || "Other";
  root.dataset.category = categoryLabel;
  root.dataset.search   = `${item.title || ""} ${categoryLabel} ${item.building || ""} ${item.color || ""}`;

  if (item.photos && item.photos.length > 0) {
    const img = document.createElement("img");
    img.src = item.photos[0];
    img.alt = item.title || "Lost item photo";
    img.style.width = "100%";
    img.style.height = "150px";
    img.style.objectFit = "cover";
    img.style.display = "block";
    photo.appendChild(img);
  } else {
    photo.classList.add(categoryPhotoClass(categoryLabel));
  }

  card.querySelector("[data-card-category]").textContent = categoryLabel;
  card.querySelector("[data-card-date]").textContent     = formatDisplayDate(item.date);
  card.querySelector("[data-card-name]").textContent     = item.title;
  card.querySelector("[data-card-detail]").textContent   = item.description || "No additional details.";
  card.querySelector("[data-card-place]").textContent    = `⌖ ${item.building}`;

  const action = card.querySelector("[data-card-action]");
  action.textContent = "I found this item";

  action.addEventListener("click", () => {
    reportType = "found";
    prefillItemName = item.title || "";
    navigate("new");
    showToast("Tell us where you found this item.");
  });

  return card;
}

async function renderBrowse() {
  app.replaceChildren(cloneTemplate("browse-view-template"));

  const backLink = app.querySelector(".back-link");
  if (backLink) backLink.addEventListener("click", e => { e.preventDefault(); navigate("new"); });

  document.querySelector("[data-browse-title]").textContent = "Browse lost items.";
  document.querySelector("[data-browse-lead]").textContent  = "Recognize something? Open a report and let the student know you may have found it.";

  const countEl   = document.querySelector("[data-browse-count]");
  const grid      = document.querySelector("[data-card-grid]");
  const search    = document.querySelector("[data-search]");
  const catFilter = document.querySelector("[data-category-filter]");
  const noResults = document.querySelector("[data-no-results]");

  countEl.textContent = "Loading...";

  let items = [];
  try {
    const data = await apiJson("/includes/lf-items-handler.php?type=lost");
    items = data.items || [];
  } catch (error) {
    countEl.textContent = "0 active reports";
    noResults.textContent = error.message || "Could not load lost items.";
    noResults.hidden = false;
    return;
  }

  if (getRoute() !== "browse") return;

  countEl.textContent = `${items.length} active ${items.length === 1 ? "report" : "reports"}`;
  items.forEach(item => grid.append(createBrowseCard(item)));

  const filterItems = () => {
    const q   = search.value.toLowerCase();
    const cat = catFilter.value;
    let visible = 0;
    grid.querySelectorAll(".lost-card").forEach(card => {
      const matches = card.dataset.search.toLowerCase().includes(q) &&
                      (cat === "all" || card.dataset.category === cat);
      card.hidden = !matches;
      if (matches) visible += 1;
    });
    noResults.textContent = "No reports match your search.";
    noResults.hidden = visible !== 0;
  };

  filterItems();
  search.addEventListener("input", filterItems);
  catFilter.addEventListener("change", filterItems);
}

function renderRoute() {
  const route = getRoute();
  if (route === "claim")           renderClaim();
  else if (route === "my-claims")  renderMyClaims();
  else if (route === "browse")     renderBrowse();
  else                             renderNew();
}

window.addEventListener("hashchange", renderRoute);
window.addEventListener("focus", () => {
  const route = getRoute();
  if (route === "claim" || route === "my-claims" || route === "browse") {
    renderRoute();
  }
});

renderRoute();
