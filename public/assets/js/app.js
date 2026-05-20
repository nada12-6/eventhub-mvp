'use strict';

const API = window.EVENTHUB_BASE || '';
const STATE = { currentTab:'all', dashInterval:null, debounceTimer:null, selectedEvent:null, eventsById:new Map(), fullNotified:new Set(), seatInterval:null };
const CATEGORY_COLORS = {
  tech:{bg:'#DBEAFE',text:'#1D4ED8',primary:'#2563EB'},
  design:{bg:'#EDE9FE',text:'#6D28D9',primary:'#7C3AED'},
  business:{bg:'#FEF3C7',text:'#B45309',primary:'#EA580C'},
  science:{bg:'#DCFCE7',text:'#15803D',primary:'#16A34A'}
};

async function loadEvents() {
  const keyword = document.getElementById('search-input')?.value || '';
  const category = document.getElementById('filter-category')?.value || '';
  const hasPlaces = document.getElementById('filter-places')?.value === '1';
  showSkeletons();
  try {
    const response = await fetch(`${API}/api/events`, {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({keyword,category,has_places:hasPlaces,tab:STATE.currentTab})});
    if (!response.ok) throw new Error('HTTP '+response.status);
    const data = await response.json();
    if (data.success) { renderEventCards(data.data); updateHeroStats(data.data); startSeatCounter(); }
    else showGridError(data.error || 'Erreur inconnue.');
  } catch (err) {
    console.error('[loadEvents]', err);
    showToast('Impossible de charger les evenements.', 'error');
    showGridError('Erreur de connexion au serveur.');
  }
}

async function registerToEvent(eventId, name, email) {
  setButtonLoading('btn-register', true, 'Inscription en cours...');
  try {
    const response = await fetch(`${API}/events/register`, {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({event_id:eventId,name,email})});
    const data = await response.json();
    if (data.success) {
      closeRegisterModal();
      showToast(data.mail_sent ? 'Inscription reussie ! Ticket envoye par email.' : 'Inscription reussie, mais email non envoye. Verifie SMTP.', data.mail_sent ? 'success' : 'error');
      updateSeatCard(eventId, data.registered, data.capacity, data.capacity_pct, data.is_full);
      if (data.alert_sent) showToast("Alerte 80% envoyee a l'organisateur", 'info');
    } else showToast(data.error || "Erreur lors de l'inscription.", 'error');
  } catch (err) {
    console.error('[registerToEvent]', err);
    showToast('Erreur reseau. Veuillez reessayer.', 'error');
  } finally {
    setButtonLoading('btn-register', false, "S'inscrire");
  }
}

function debounceSearch(){ clearTimeout(STATE.debounceTimer); STATE.debounceTimer=setTimeout(loadEvents,400); }

function startDashboard(){ if(STATE.dashInterval)clearInterval(STATE.dashInterval); fetchDashboardStats(); STATE.dashInterval=setInterval(fetchDashboardStats,30000); }

async function fetchDashboardStats(){
  const errEl=document.getElementById('dash-error');
  try{
    const r=await fetch(`${API}/api/stats`); if(!r.ok)throw new Error('HTTP '+r.status);
    const data=await r.json(); if(!data.success)throw new Error(data.error);
    animateCounter('kpi-total',Number(data.summary.total_registered||0));
    animateCounter('kpi-new-24h',Number(data.summary.new_last_24h||0));
    animateCounter('kpi-alertes',Number(data.summary.alert_count||0));
    const taux=document.getElementById('kpi-taux'); if(taux)taux.textContent=(data.summary.avg_fill_pct||0)+'%';
    renderTop3(data.top3||[]);
    (data.per_event||[]).forEach(e=>{ if(Number(e.fill_percentage)>=100&&!STATE.fullNotified.has(e.id)){STATE.fullNotified.add(e.id);showToast(`${e.title} est maintenant complet`, 'info');}});
    const last=document.getElementById('last-update'); if(last)last.textContent='Mis a jour a '+new Date().toLocaleTimeString('fr-FR');
    if(errEl)errEl.textContent='';
  }catch(err){
    console.error('[fetchDashboardStats]',err);
    if(errEl)errEl.textContent='Erreur de chargement, nouvel essai dans 10s.';
    clearInterval(STATE.dashInterval);
    setTimeout(startDashboard,10000);
    showToast('Erreur dashboard. Nouvelle tentative dans 10s.', 'error');
  }
}

function renderTop3(items){
  const c=document.getElementById('top3-container'); if(!c)return;
  c.innerHTML=items.map((e,i)=>`<div class="rounded-2xl border border-slate-200 p-4"><p class="text-xs text-slate-400">#${i+1}</p><h3 class="font-display font-bold">${escapeHtml(e.title)}</h3><p class="text-sm text-slate-500">${e.registered_count}/${e.capacity} inscrits</p><div class="cap-bar mt-3"><div class="cap-bar-fill" style="width:${e.fill_percentage}%;background:#2563eb"></div></div></div>`).join('');
}

// Live Seat Counter: polling silencieux toutes les 10s qui met seulement a jour les cartes visibles.
// C'est utile UX quand plusieurs visiteurs s'inscrivent en meme temps: les places changent sans recharger toute la grille.
function startSeatCounter(){ if(STATE.seatInterval)clearInterval(STATE.seatInterval); STATE.seatInterval=setInterval(refreshVisibleSeats,10000); }
async function refreshVisibleSeats(){
  if(!document.getElementById('events-grid'))return;
  try{const r=await fetch(`${API}/api/events`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({tab:STATE.currentTab})});const data=await r.json();if(!data.success)return;(data.data||[]).forEach(e=>updateSeatCard(e.id,e.registered_count,e.capacity,e.fill_percentage,e.available_places<=0));}catch(_){}
}

function filterTab(tab,el){STATE.currentTab=tab;document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));el.classList.add('active');loadEvents();}
function renderEventCards(events){
  const grid=document.getElementById('events-grid'); if(!grid)return;
  STATE.eventsById = new Map((events || []).map(e => [Number(e.id), e]));
  if(!events||!events.length){grid.innerHTML='<div class="col-span-3 text-center py-16"><p class="font-display font-bold text-slate-600 text-lg">Aucun evenement trouve</p></div>';return;}
  grid.innerHTML=events.map(e=>{const pct=parseInt(e.fill_percentage)||0,isFull=e.available_places<=0,isWarn=pct>=80&&!isFull,colors=CATEGORY_COLORS[e.category]||CATEGORY_COLORS.tech,bar=isFull?'#DC2626':isWarn?'#F59E0B':colors.primary;return `<div class="event-card bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col shadow-sm" data-event-id="${e.id}"><div class="h-2" style="background:${colors.primary}"></div><div class="p-5 flex flex-col flex-1"><div class="flex items-start gap-2 mb-3 flex-wrap"><span class="badge" style="background:${colors.bg};color:${colors.text}">${escapeHtml(e.category)}</span>${isFull?'<span class="badge" style="background:#FEE2E2;color:#DC2626">Complet</span>':''}${isWarn?'<span class="badge" style="background:#FEF3C7;color:#B45309">Quasi plein</span>':''}</div><h3 class="font-display font-bold text-base text-slate-900 mb-1 leading-snug">${escapeHtml(e.title)}</h3><p class="text-xs text-slate-500 mb-1">${formatDate(e.event_date)}</p><p class="text-xs text-slate-500 mb-3">${escapeHtml(e.location)}</p><p class="text-xs text-slate-600 leading-relaxed flex-1">${escapeHtml(e.description)}</p><div class="mt-4"><div class="flex justify-between text-xs font-display font-bold mb-1"><span class="text-slate-400">Capacite</span><span style="color:${bar}" id="places-${e.id}">${e.registered_count} / ${e.capacity}</span></div><div class="cap-bar"><div class="cap-bar-fill" id="bar-${e.id}" style="width:${pct}%;background:${bar}"></div></div>${!isFull?`<p class="text-xs text-slate-400 mt-1">${e.available_places} place(s) restante(s)</p>`:''}</div><div class="grid grid-cols-2 gap-3 mt-4"><button type="button" onclick="openDetailsModal(${e.id})" class="py-2.5 rounded-xl font-display font-bold text-xs border border-slate-200 text-slate-700 hover:bg-slate-50 transition">Details</button><button id="btn-${e.id}" ${isFull?'disabled':`onclick="openRegisterModal(${e.id}, '${escapeAttr(e.title)}')"`} class="py-2.5 rounded-xl font-display font-bold text-xs text-white ${isFull?'opacity-40 cursor-not-allowed':'hover:opacity-90 transition'}" style="background:${isFull?'#94A3B8':colors.primary}">${isFull?'Complet':"S'inscrire"}</button></div></div></div>`}).join('');
}

function updateSeatCard(id,registered,capacity,pct,isFull){const p=document.getElementById('places-'+id),b=document.getElementById('bar-'+id),btn=document.getElementById('btn-'+id);if(p)p.textContent=`${registered} / ${capacity}`;if(b){b.style.width=pct+'%';b.style.background=isFull?'#DC2626':pct>=80?'#F59E0B':'#2563EB';}if(isFull&&btn){btn.disabled=true;btn.textContent='Complet';btn.classList.add('opacity-40','cursor-not-allowed');}}
function openRegisterModal(id,title=''){STATE.selectedEvent=id;const e=STATE.eventsById.get(Number(id));document.getElementById('reg-event-title').textContent=title || (e?.title || '');document.getElementById('modal-reg').classList.remove('hidden');}
function closeRegisterModal(){document.getElementById('modal-reg').classList.add('hidden');}
function openDetailsModal(id){const e=STATE.eventsById.get(Number(id));if(!e)return;const pct=parseInt(e.fill_percentage)||0,colors=CATEGORY_COLORS[e.category]||CATEGORY_COLORS.tech,isFull=e.available_places<=0;document.getElementById('details-category').textContent=e.category;document.getElementById('details-category').style.background=colors.bg;document.getElementById('details-category').style.color=colors.text;document.getElementById('details-title').textContent=e.title;document.getElementById('details-date').textContent=formatDate(e.event_date);document.getElementById('details-location').textContent=e.location;document.getElementById('details-description').textContent=e.description;document.getElementById('details-places').textContent=`${e.registered_count} / ${e.capacity} inscrits`;document.getElementById('details-bar').style.width=pct+'%';document.getElementById('details-bar').style.background=isFull?'#DC2626':pct>=80?'#F59E0B':colors.primary;const btn=document.getElementById('details-register');btn.disabled=isFull;btn.textContent=isFull?'Complet':"S'inscrire";btn.onclick=function(){closeDetailsModal();openRegisterModal(e.id,e.title);};document.getElementById('modal-details').classList.remove('hidden');}
function closeDetailsModal(){document.getElementById('modal-details').classList.add('hidden');}
function openLoginModal(){document.getElementById('modal-login').classList.remove('hidden');}
function closeLoginModal(){document.getElementById('modal-login').classList.add('hidden');}
async function fakeLogin(){try{const r=await fetch(`${API}/auth/login`,{method:'POST'});const data=await r.json();if(data.success){showToast("Connecte en tant qu'organisateur", 'success');window.location.href=data.redirect||`${API}/dashboard`;}else{showToast('Connexion impossible','error');}}catch(_){showToast('Erreur connexion','error');}}
function submitRegistration(){registerToEvent(STATE.selectedEvent,document.getElementById('reg-name').value,document.getElementById('reg-email').value);}
async function createEvent(e){e.preventDefault();const fd=new FormData(e.target),body=Object.fromEntries(fd.entries());try{const r=await fetch(`${API}/events/create`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});const data=await r.json();showToast(data.success?'Evenement cree avec succes':data.error,data.success?'success':'error');if(data.success){e.target.reset();setTimeout(()=>{window.location.href=`${API}/`;},700);}}catch(_){showToast('Erreur reseau','error');}}
function showSkeletons(count=3){const grid=document.getElementById('events-grid');if(!grid)return;grid.innerHTML=Array.from({length:count},()=>'<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm"><div class="skeleton h-2 w-full mb-4"></div><div class="skeleton h-5 w-3/4 mb-2"></div><div class="skeleton h-3 w-1/2 mb-1"></div><div class="skeleton h-3 w-2/3 mb-4"></div><div class="skeleton h-9 w-28 rounded-xl"></div></div>').join('');}
function showGridError(message){const g=document.getElementById('events-grid');if(g)g.innerHTML=`<div class="col-span-3 text-center py-16"><p class="font-display font-bold text-red-600">${escapeHtml(message)}</p><button onclick="loadEvents()" class="mt-4 px-6 py-2 rounded-lg text-sm font-display font-bold text-white" style="background:#2563eb">Reessayer</button></div>`;}
function showToast(message,type='info'){const c=document.getElementById('toast-container');if(!c)return;const t=document.createElement('div');t.className=`toast ${type}`;t.textContent=message;c.appendChild(t);setTimeout(()=>{t.style.cssText='opacity:0;transform:translateX(120%);transition:all .3s ease';setTimeout(()=>t.remove(),300);},3500);}
function setButtonLoading(id,loading,text='Chargement...'){const b=document.getElementById(id);if(!b)return;b.disabled=loading;if(loading){b.dataset.originalText=b.textContent;b.innerHTML=`<span class="spinner"></span> ${text}`;}else b.textContent=b.dataset.originalText||text;}
function animateCounter(id,target){const el=document.getElementById(id);if(!el)return;const start=parseInt(el.textContent)||0,diff=target-start;let step=0;const timer=setInterval(()=>{step++;el.textContent=Math.round(start+diff*(step/24));if(step>=24){el.textContent=target;clearInterval(timer);}},20);}
function updateHeroStats(events){animateCounter('h-total',events.length);animateCounter('h-inscrits',events.reduce((s,e)=>s+Number(e.registered_count||0),0));animateCounter('h-complets',events.filter(e=>Number(e.available_places)<=0).length);fetch(`${API}/api/stats`).then(r=>r.json()).then(d=>animateCounter('h-new24',Number(d.summary?.new_last_24h||0))).catch(()=>{});}
function formatDate(d){return d?new Date(d.replace(' ','T')).toLocaleDateString('fr-FR',{weekday:'short',day:'numeric',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}).replace(':','h'):'-';}
function escapeHtml(s){return String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
function escapeAttr(s){return escapeHtml(s).replace(/'/g,'&#039;');}
document.addEventListener('DOMContentLoaded',()=>{if(document.getElementById('events-grid'))loadEvents();if(document.getElementById('kpi-total'))startDashboard();});

Object.assign(window, {
  loadEvents,
  debounceSearch,
  filterTab,
  openRegisterModal,
  closeRegisterModal,
  openDetailsModal,
  closeDetailsModal,
  openLoginModal,
  closeLoginModal,
  fakeLogin,
  submitRegistration,
  createEvent
});
