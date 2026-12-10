/* PropDirect — backend connector.
   Original UI ke saare localStorage wale functions yahan PHP/MySQL API se replace hote hain. */
(function () {
  'use strict';
  const UI_KEY = 'propdirect_ui_v1';
  let authMode = 'login';
  let enquiryProject = null;
  const contactTried = {};

  /* ---------- API helper ---------- */
  async function api(action, opts) {
    opts = opts || {};
    const method = opts.body ? 'POST' : 'GET';
    let res;
    try {
      res = await fetch('api/index.php?r=' + encodeURIComponent(action), {
        method, credentials: 'same-origin',
        headers: method === 'GET' ? {} : { 'Content-Type': 'application/json', 'X-Requested-With': 'PropDirect' },
        body: opts.body ? JSON.stringify(opts.body) : undefined
      });
    } catch (e) { throw new Error('Server se connect nahi ho paya. Apache aur MySQL chalu hain?'); }
    let data;
    try { data = await res.json(); } catch (e) { throw new Error('Server ne galat response diya. Apache/PHP chal raha hai? (api/index.php check karein)'); }
    if (!res.ok || data.ok === false) { const err = new Error(data.error || 'Request failed'); err.status = res.status; throw err; }
    return data;
  }
  window.pdApi = api;
  const guard = fn => async (...a) => { try { return await fn(...a); } catch (e) { toast(e.message); if (e.status === 401) location.hash = '#/login'; if (e.status === 402) location.hash = '#/plans'; } };

  /* ---------- UI-only local state (theme, city, compare...) ---------- */
  function loadUi() {
    try { const u = JSON.parse(localStorage.getItem(UI_KEY) || '{}');
      ['selectedCity', 'searchMode', 'compare', 'recentlyViewed', 'adminTab'].forEach(k => { if (u[k] !== undefined) State[k] = u[k]; });
    } catch (e) {}
  }
  saveState = function () {
    try {
      const u = {}; ['selectedCity', 'searchMode', 'compare', 'recentlyViewed', 'adminTab'].forEach(k => u[k] = State[k]);
      localStorage.setItem(UI_KEY, JSON.stringify(u));
    } catch (e) {}
    updateAuthHeader();
  };

  /* ---------- hydrate from server ---------- */
  function applyBootstrap(d) {
    const u = d.user, s = d.subscription;
    State.user = u ? u.name : null; State.userEmail = u ? u.email : null;
    State.userPhone = u ? (u.phone || '') : ''; State.isAdmin = !!(u && u.role === 'admin');
    State.userPlan = s ? s.planId : null; State.planExp = s ? s.expiresAt : null; State.sub = s || null;
    State.properties = d.properties; State.plans = d.plans; State.saved = d.saved;
    State.appointments = d.appointments; State.payments = d.payments;
    PROJECTS_DATA.splice(0, PROJECTS_DATA.length, ...d.projects);
    State.adminLoaded = false;
  }
  async function refresh() { applyBootstrap(await api('bootstrap')); updateAuthHeader(); }
  async function loadAdmin() {
    const d = await api('admin_data');
    State.adminProps = d.properties; State.adminAppts = d.appointments;
    State.adminRevenue = d.revenue; State.adminUsers = d.users; State.adminLoaded = true;
  }

  /* ---------- route wrapper (async data per route) ---------- */
  const baseRender = renderRoute;
  renderRoute = function () {
    baseRender();
    const parts = (location.hash.slice(2) || '').split('/'), route = parts[0], param = parts[1];
    if (route === 'admin' && State.isAdmin && !State.adminLoaded) {
      loadAdmin().then(() => baseRender()).catch(e => toast(e.message));
    }
    if (route === 'p' && param) ensureContact(Number(param));
  };
  async function ensureContact(pid) {
    const p = State.properties.find(x => x.id === pid);
    if (!p || !State.user || !pdPlanActive() || (p.owner && p.owner.phone) || contactTried[pid]) return;
    contactTried[pid] = true;
    try {
      const d = await api('unlock_contact', { body: { property_id: pid } });
      p.owner = Object.assign({}, p.owner, d.owner);
      if (d.subscription) State.sub = d.subscription;
    } catch (e) { p._lockMsg = e.message; }
    baseRender();
  }
  window.pdLockMsg = function (p) {
    if (p._lockMsg) return pdEsc(p._lockMsg);
    if (!State.user) return 'Log in and activate a membership pass to unlock verified owner contact details.';
    if (pdPlanActive()) return 'Unlocking owner contact…';
    return 'Activate a membership pass to unlock verified owner contact details.';
  };

  /* ---------- auth ---------- */
  Views.login = () => {
    const reg = authMode === 'register';
    const tab = (m, t) => `<button type="button" onclick="pdSetAuthMode('${m}')" class="flex-1 py-2 rounded-xl font-bold ${authMode === m ? 'bg-brand-accent text-white' : 'text-slate-500'}">${t}</button>`;
    const inp = 'w-full px-3 py-2.5 border rounded-xl dark:bg-navy-950 dark:border-slate-700';
    return `<div class="max-w-5xl mx-auto py-4">
      <div class="grid md:grid-cols-2 rounded-3xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900 shadow-sm">
        <div class="bg-gradient-to-br from-brand-700 to-brand-500 text-white p-8 sm:p-10 flex flex-col justify-center space-y-6">
          <div class="w-12 h-12 rounded-xl bg-white/15 flex items-center justify-center text-xl"><i class="fa-solid fa-house-flag"></i></div>
          <div class="space-y-2"><h1 class="text-3xl font-display font-extrabold">${reg ? 'Create Account' : 'Welcome Back'}</h1>
          <p class="text-xs text-white/80 leading-relaxed">${reg ? 'Join PropDirect to save properties and book site visits.' : 'Log in to manage your site visits, saved properties and membership pass.'}</p></div>
          <ul class="space-y-3 text-xs font-semibold">
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-300"></i>Zero brokerage, direct verified owners</li>
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-300"></i>Unlock owner contacts with a plan</li>
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-300"></i>Book and track site visits</li>
          </ul>
        </div>
        <div class="p-8 sm:p-10 flex flex-col justify-center">
          <h2 class="text-xl font-display font-extrabold mb-1">${reg ? 'Register' : 'Sign In'}</h2>
          <p class="text-xs text-slate-500 mb-5">${reg ? 'Create your account to continue.' : 'Enter your details to continue.'}</p>
          <form onsubmit="submitLogin(event)" class="space-y-4 text-xs">
            <div class="flex gap-2 text-xs">${tab('login', 'Log In')}${tab('register', 'Register')}</div>
            ${reg ? `<div><label class="block font-bold mb-1">Full Name *</label><input id="lName" required minlength="2" class="${inp}"></div>
            <div><label class="block font-bold mb-1">Mobile (optional)</label><input id="lPhone" pattern="[6-9][0-9]{9}" placeholder="10-digit mobile" class="${inp}"></div>` : ''}
            <div><label class="block font-bold mb-1">Email Address *</label><input id="lEmail" type="email" required autocomplete="email" class="${inp}"></div>
            <div><label class="block font-bold mb-1">Password *</label><input id="lPassword" type="password" required minlength="6" autocomplete="${reg ? 'new-password' : 'current-password'}" class="${inp}"></div>
            <button type="submit" class="w-full py-3 bg-brand-accent hover:bg-brand-accentHover text-white font-extrabold rounded-xl shadow-lg transition-colors">${reg ? 'Create Account' : 'Sign In'}</button>
          </form>
        </div>
      </div>
    </div>`;
  };
  window.pdSetAuthMode = m => { authMode = m; renderRoute(); };
  submitLogin = guard(async function (e) {
    e.preventDefault();
    const g = id => (document.getElementById(id) || {}).value || '';
    const body = { email: g('lEmail').trim(), password: g('lPassword') };
    if (authMode === 'register') { body.name = g('lName').trim(); body.phone = g('lPhone').trim(); }
    await api(authMode === 'register' ? 'register' : 'login', { body });
    await refresh();
    toast(authMode === 'register' ? 'Account created. Welcome!' : 'Signed in successfully.', 'success');
    location.hash = '#/dashboard'; renderRoute();
  });
  logout = guard(async function () {
    await api('logout', { body: {} }); await refresh();
    toast('Logged out'); location.hash = '#/'; renderRoute();
  });

  /* ---------- saved / post property / booking ---------- */
  toggleSave = guard(async function (id, e) {
    if (e) e.stopPropagation();
    if (!State.user) { toast('Please log in to save properties.'); location.hash = '#/login'; return; }
    const d = await api('save_toggle', { body: { property_id: Number(id) } });
    State.saved = d.saved;
    toast(d.isSaved ? 'Property saved' : 'Removed from saved properties', 'success'); renderRoute();
  });
  const baseOpenPost = openPostPropertyModal;
  openPostPropertyModal = function () {
    if (!State.user) { toast('Please log in to post a property.'); location.hash = '#/login'; return; }
    return baseOpenPost.apply(this, arguments);
  };
  submitPostProperty = guard(async function (e) {
    e.preventDefault();
    const g = id => (document.getElementById(id) || {}).value || '';
    const d = await api('property_create', { body: {
      title: g('ppTitle'), purpose: g('ppPurpose'), type: g('ppType'), city: g('ppCity'), locality: g('ppLocality'),
      price: Number(g('ppPrice')), area: Number(g('ppArea')), bedrooms: Number(g('ppBhk')), bathrooms: Number(g('ppBath')),
      phone: g('ppPhone'), email: g('ppEmail'), description: g('ppDesc') } });
    State.properties.unshift(d.property); closeModal();
    toast('Listing published. Verification is pending.', 'success'); location.hash = '#/listings'; renderRoute();
  });
  submitBooking = guard(async function (e, pid) {
    e.preventDefault();
    if (!State.user) { toast('Please log in to book a site visit.'); location.hash = '#/login'; return; }
    const g = id => (document.getElementById(id) || {}).value || '';
    const d = await api('appointment_create', { body: { property_id: Number(pid), date: g('bDate'), time: g('bTime'), name: g('bName'), mobile: g('bMobile') } });
    State.appointments.unshift(d.appointment); await refresh();
    location.hash = '#/confirm/' + d.appointment.id;
  });
  rescheduleAppt = guard(async function (id) {
    await api('appointment_update', { body: { code: id, action: 'reschedule' } }); await refresh(); toast('Visit moved by 7 days.', 'success'); renderRoute();
  });
  cancelAppt = guard(async function (id) {
    if (!confirm('Cancel this visit?')) return;
    await api('appointment_update', { body: { code: id, action: 'cancel' } }); await refresh(); renderRoute();
  });

  /* ---------- misc forms ---------- */
  subscribeAlerts = guard(async function (e) {
    e.preventDefault();
    const f = e.target, email = f.querySelector('input[type=email]').value.trim();
    await api('subscribe', { body: { email } }); toast('Subscribed to property alerts.', 'success'); f.reset();
  });
  const baseEnquiry = pdProjectEnquiry;
  pdProjectEnquiry = function (id) { enquiryProject = id; return baseEnquiry(id); };
  pdSubmitProjectEnquiry = guard(async function (e) {
    e.preventDefault();
    const ins = e.target.querySelectorAll('input');
    await api('project_enquiry', { body: { project_id: enquiryProject, name: ins[0].value, phone: ins[1].value } });
    closeModal(); toast('Callback request submitted! Our team will reach out.', 'success');
  });

  /* ---------- payments ---------- */
  const baseSelectPlan = selectPlan;
  selectPlan = function (id, pid) {
    if (!State.user) { toast('Please log in to buy a membership pass.'); location.hash = '#/login'; return; }
    return baseSelectPlan(id, pid);
  };
  pdPaymentProcessing = async function (plan) {
    const val = id => (document.getElementById(id) || {}).value || '';
    let ref = '';
    if (pdPayMethod === 'card') ref = 'Card •••• ' + val('payCard').replace(/\D/g, '').slice(-4);
    else if (pdPayMethod === 'upi') { const v = val('payUpi').trim(); ref = 'UPI ' + v.slice(0, 2) + '***' + v.slice(v.indexOf('@')); }
    else ref = val('payBank');
    openModal(`<div class="bg-white dark:bg-navy-900 rounded-3xl max-w-sm w-full border border-slate-200 dark:border-slate-800 p-10 text-center space-y-4"><div class="w-14 h-14 mx-auto border-4 border-slate-200 dark:border-slate-700 border-t-brand-accent rounded-full animate-spin"></div><h2 class="text-sm font-display font-extrabold">Processing payment…</h2><p class="text-xs text-slate-500">Please do not close or refresh this window.</p></div>`);
    try {
      const [d] = await Promise.all([api('checkout', { body: { plan_id: plan.id, method: pdPayMethod, ref } }), new Promise(r => setTimeout(r, 1500))]);
      await refresh();
      showReceipt(plan, d);
    } catch (e) { closeModal(); toast(e.message); }
  };
  function showReceipt(plan, d) {
    const pid = pdPending && pdPending.pid; pdPending = null;
    openModal(`<div class="bg-white dark:bg-navy-900 rounded-3xl max-w-sm w-full border border-slate-200 dark:border-slate-800 p-8 text-center space-y-4">
      <div class="w-16 h-16 mx-auto rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-600 flex items-center justify-center text-3xl"><i class="fa-solid fa-circle-check"></i></div>
      <h2 class="text-xl font-display font-extrabold">Payment Successful</h2>
      <p class="text-xs text-slate-500">Your <b>${pdEsc(plan.name)}</b> is now active.</p>
      <div class="glass-card rounded-2xl border border-slate-200 dark:border-slate-800 p-4 text-left text-xs space-y-1.5">
        <div class="flex justify-between"><span class="text-slate-500">Amount paid</span><span class="font-bold">${pdMoney(d.total)}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Method</span><span class="font-bold capitalize">${pdEsc(d.method)}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Transaction ID</span><span class="font-mono">${pdEsc(d.txn)}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Valid until</span><span class="font-bold">${pdEsc(d.validUntil)}</span></div></div>
      <button onclick="pdFinishPayment(${pid ? "'" + pid + "'" : 'null'})" class="w-full py-3 bg-brand-accent hover:bg-brand-accentHover text-white font-extrabold rounded-xl">${pid ? 'View Unlocked Property' : 'Go to My Workspace'}</button></div>`);
    toast('Membership activated successfully!', 'success');
  }

  /* ---------- dashboard extras ---------- */
  const baseDash = Views.dashboard;
  Views.dashboard = () => {
    let h = baseDash();
    if (!State.user) return h;
    const s = State.sub, lim = v => v === null ? 'Unlimited' : v;
    let extra = '';
    if (s) extra += `<div class="glass-card p-5 rounded-2xl border text-xs flex flex-wrap gap-6"><div><div class="text-slate-400 uppercase font-bold">Owner contacts used</div><div class="text-lg font-bold">${s.contactsUsed} / ${lim(s.contactLimit)}</div></div><div><div class="text-slate-400 uppercase font-bold">Site visits used</div><div class="text-lg font-bold">${s.visitsUsed} / ${lim(s.visitLimit)}</div></div></div>`;
    if ((State.payments || []).length) extra += `<div class="space-y-3"><h2 class="text-xl font-bold">Payment History</h2><div class="glass-card rounded-2xl border overflow-x-auto"><table class="w-full text-left text-xs"><thead class="bg-slate-100 dark:bg-navy-900 border-b dark:border-slate-800"><tr><th class="p-3">Transaction</th><th class="p-3">Plan</th><th class="p-3">Amount</th><th class="p-3">Method</th><th class="p-3">Date</th></tr></thead><tbody class="divide-y dark:divide-slate-800">${State.payments.map(p => `<tr><td class="p-3 font-mono">${pdEsc(p.txn)}</td><td class="p-3 font-bold">${pdEsc(p.plan)}</td><td class="p-3">${pdMoney(p.amount)}</td><td class="p-3 capitalize">${pdEsc(p.method)}</td><td class="p-3">${pdEsc(p.date)}</td></tr>`).join('')}</tbody></table></div></div>`;
    const i = h.lastIndexOf('</div>');
    return i < 0 ? h : h.slice(0, i) + extra + h.slice(i);
  };

  /* ---------- admin ---------- */
  const baseAdmin = Views.admin;
  Views.admin = () => {
    if (!State.user) return `<div class="max-w-md mx-auto text-center p-8 glass-card rounded-2xl border space-y-3"><h2 class="text-2xl font-bold">Admin Login Required</h2><a href="#/login" class="inline-block py-2.5 px-6 bg-brand-accent text-white font-bold text-xs rounded-xl">Log In</a></div>`;
    if (!State.isAdmin) return `<div class="max-w-md mx-auto text-center p-8 glass-card rounded-2xl border"><h2 class="text-2xl font-bold">Access Denied</h2><p class="text-xs text-slate-500 mt-2">This area is only for administrators.</p></div>`;
    if (!State.adminLoaded) return `<div class="text-center text-xs text-slate-500 py-12">Loading admin data…</div>`;
    const sp = State.properties, sa = State.appointments;
    State.properties = State.adminProps; State.appointments = State.adminAppts;
    try { return baseAdmin().replace('₹1.48 L', formatINR(State.adminRevenue || 0)); }
    finally { State.properties = sp; State.appointments = sa; }
  };
  async function adminDo(fn) { await fn(); await refresh(); await loadAdmin(); State.adminLoaded = true; baseRender(); }
  updatePropStatus = guard((id, v) => adminDo(() => api('property_status', { body: { id: Number(id), status: v } })));
  updateApptStatus = guard((id, v) => adminDo(() => api('appointment_status', { body: { code: id, status: v } })));
  deleteProperty = guard(async function (id) {
    if (!confirm('Delete this listing?')) return;
    await adminDo(() => api('property_delete', { body: { id: Number(id) } }));
  });
  savePropertyEdit = guard(async function (e, id) {
    e.preventDefault();
    const g = x => document.getElementById(x).value;
    await adminDo(() => api('property_update', { body: { id, title: g('editTitle'), price: Number(g('editPrice')), locality: g('editLocality'), description: g('editDesc') } }));
    closeModal();
  });
  updatePlanPrice = guard(async function (id, v) {
    await api('plan_update', { body: { id, price: Number(v) } }); await refresh(); toast('Plan price updated.', 'success');
  });
  setAdminTab = function (t) { State.adminTab = t; saveState(); baseRender(); };

  /* ---------- boot ---------- */
  loadUi();
  refresh().then(renderRoute).catch(e => {
    document.getElementById('app').innerHTML = `<div class="max-w-xl mx-auto text-center p-8 glass-card rounded-2xl border space-y-2"><h2 class="text-xl font-bold">Backend se connect nahi ho paya</h2><p class="text-xs text-slate-500">${pdEsc(e.message)}</p></div>`;
  });
})();
