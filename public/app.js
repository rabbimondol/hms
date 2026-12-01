import {icon as I} from './icons.js'
const $=s=>document.querySelector(s),app=$('#app'),modal=$('#modal')
let S={},account,session,tab='dashboard',term='',filter='',page=1,toastTimer
const titles={prescriptions:'Prescriptions',dashboard:'Overview',patients:'Patients',appointments:'Appointments',doctors:'Doctors',admissions:'Admissions',laboratory:'Laboratory',pharmacy:'Pharmacy',billing:'Billing',reports:'Reports',staff:'Staff access',encounters:'Clinical visits',audit:'Audit log',hospitals:'Hospital network'}
const singular={prescriptions:'prescription',patients:'patient',appointments:'appointment',doctors:'doctor',admissions:'admission',laboratory:'lab order',pharmacy:'stock item',billing:'invoice',encounters:'clinical visit',staff:'staff member',hospitals:'hospital'}
const labels={visit:'Patient and active visit',care_source:'Prescribing visit',item:'Medicine',instructions:'Prescription instructions',dob:'Date of birth',blood:'Blood group',price:'Unit price (BDT)',amount:'Amount (BDT)',reorder:'Reorder level',patient:'Patient',doctor:'Doctor',record_id:'Record',created_at:'Date & time',staff_count:'Active staff',patient_count:'Patients',occupied:'Occupied beds',capacity:'Bed capacity',hospital:'Hospital name',follow_up:'Follow-up date',plan:'Care plan',reason:'Reason for visit'}
const groups=[['Workspace',['dashboard','appointments','patients','doctors','admissions','encounters','prescriptions']],['Operations',['laboratory','pharmacy','billing','reports']],['Administration',['hospitals','staff','audit']]]
const escape=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))
const label=k=>labels[k]||k[0].toUpperCase()+k.slice(1)
const money=v=>'৳'+Number(v).toLocaleString('en-BD',{maximumFractionDigits:2})
const available=k=>Object.hasOwn(titles,k)&&(k==='dashboard'||(k==='reports'&&!['Patient','Doctor','Pharmacist'].includes(account?.role))||(Array.isArray(S[k])&&!(account?.role==='Patient'&&['patients','doctors'].includes(k))&&!(account?.role==='Doctor'&&k==='doctors')))
const initials=n=>String(n).replace(/^Dr\. /,'').split(' ').slice(0,2).map(v=>v[0]).join('').toUpperCase()
const avatar=(n,id=0)=>`<span class="avatar av${Number(id)%5}">${escape(initials(n))}</span>`
const stamp=(d,opts)=>new Intl.DateTimeFormat('en-GB',opts).format(new Date(d+'T12:00:00'))
const dateLabel=d=>stamp(d,{day:'numeric',month:'short',year:'numeric'})
const dt=()=>session.today
const find=(k,id)=>S[k]?.find(r=>r.id==id)
const rid=(k,r)=>(S.definitions[k]?.prefix||'ID')+'-'+String(r.id).padStart(4,'0')
const todayAp=()=>(S.appointments||[]).filter(r=>r.date===dt()).sort((a,b)=>a.time.localeCompare(b.time))
const timeStr=t=>{let [h,m]=t.split(':');return (Number(h)%12||12)+':'+m+' '+(Number(h)<12?'AM':'PM')}
const pill=s=>`<span class="pill p-${String(s).toLowerCase().replaceAll(' ','-')}"><i></i>${escape(s)}</span>`
function notify(msg){$('#toast').textContent=msg;$('#toast').className='show';clearTimeout(toastTimer);toastTimer=setTimeout(()=>$('#toast').className='',3200)}
async function api(action,data){
 const res=await fetch('api.php?action='+action,data?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':session?.token||''},body:JSON.stringify({...data,hospital_id:S.hospital?.id})}:{cache:'no-store'})
 const out=await res.json();if(!res.ok){if(res.status===401&&account){account=null;modal.close();await boot(false)}throw Error(out.error||'Request failed.')}return out
}
const brand=`<div class="brand"><span class="brandmark">${I('pulse',27)}</span><span>Carewell<span class="brand-dot">.</span><small>Hospital Management</small></span></div>`
function button(text,action,icon='plus',cls='primary'){return `<button class="${cls}" data-act="${action}">${I(icon,16)}${text}</button>`}
function nav(k){return `<button class="nav ${tab===k?'selected':''}" data-nav="${k}">${I(k)}${titles[k]}${tab===k?'<b class="navdot"></b>':''}</button>`}
function shell(){
 app.innerHTML=`<div class="layout"><aside>${brand}<div class="hospital-chip"><span class="square">${I('hospitals',19)}</span><div><b>${escape(S.hospital.name)}</b><small>${escape(S.hospital.city)}${session.demo?' · Local demo':' campus'}</small></div></div><nav>${groups.map(([g,ks])=>ks.some(available)?'<div class="group">'+g+'</div>'+ks.filter(available).map(nav).join(''):'').join('')}</nav><div class="profile">${avatar(account.name,1)}<div><b>${escape(account.name)}</b><small>${escape(account.role)}</small></div><button class="icon" data-act="logout" title="Sign out">${I('logout',17)}</button></div></aside><button class="shade" aria-label="Close navigation" data-act="menu"></button><main><header><div class="crumb"><button class="icon hamburger" data-act="menu" aria-label="Menu">${I('menu')}</button>${I('layers',17)} <span>Workspace</span> ${I('chevron',12)} <strong>${titles[tab]}</strong></div><div class="tools"><button class="text-btn" data-act="logout">Switch portal</button><button class="search-btn" data-act="search">${I('search',15)}<span>Search workspace</span><kbd>Ctrl K</kbd></button><button class="icon notice" data-act="alerts" aria-label="Notifications">${I('bell',19)}</button></div></header><div class="content" id="content"></div></main></div>`
 content()
}
function scheduleTable(rows){
 return `<div class="scroll"><table><thead><tr><th>Patient</th><th>Doctor</th><th>Time</th><th>Status</th></tr></thead><tbody>${rows.map(r=>{let p=find('patients',r.patient)?.name||'',doctor=find('doctors',r.doctor);return `<tr><td><button class="patient-cell" data-edit="appointments" data-id="${r.id}">${avatar(p,r.patient)}<span><b>${escape(p)}</b><small>${escape(r.type)}</small></span></button></td><td>${escape(doctor?.name)}</td><td class="nowrap">${timeStr(r.time)}</td><td>${pill(r.status)}</td></tr>`}).join('')}</tbody></table>${rows.length?'':'<p class="empty">No appointments scheduled for today.</p>'}</div>`
}
const stat=(k,title,value,detail,color,ic=k)=>`<button class="stat ${color}" data-nav="${k}"><span class="stat-top"><span class="stat-icon">${I(ic,20)}</span><span class="stat-label">${title}</span></span><strong>${value}</strong><small>${detail}</small></button>`
function stats(){let beds=S.admissions?.filter(r=>r.status==='Admitted').length||0;return `<div class="stats">${[S.patients&&stat('patients','Total patients',S.patients.length,'Registered patients','mint'),S.appointments&&stat('appointments','Appointments',todayAp().length,'Scheduled for today','blue'),S.admissions&&stat('admissions','Occupied beds',beds,'Of '+S.hospital.capacity+' total beds','purple'),S.billing&&stat('billing','Revenue today',money(S.billing.filter(r=>r.date===dt()&&r.status==='Paid').reduce((a,r)=>a+Number(r.amount),0)),'Paid invoices dated today','orange','wallet'),!S.billing&&S.pharmacy&&stat('pharmacy','Stock items',S.pharmacy.length,'Inventory catalogue','orange')].filter(Boolean).join('')}</div>`}
function dashboard(){
 if(['Patient','Doctor','Pharmacist'].includes(account.role))return portalHome()
 const tasks=[['patients','Register patient','Create a patient profile','mint'],['appointments','Book appointment','Schedule a consultation','blue'],['admissions','Admit patient','Assign an inpatient bed','purple'],['billing','Create invoice','Record a patient charge','orange'],['laboratory','Order lab test','Request a diagnostic test','mint'],['pharmacy','Add stock item','Update the inventory','blue']].filter(([k])=>S.writable.includes(k)).slice(0,4)
 return `<div class="page-title"><div><div class="eyebrow"><i></i> Operations dashboard</div><h1>Hospital overview</h1></div><span class="datebox">${I('appointments',16)}${stamp(dt(),{weekday:'short',day:'numeric',month:'short',year:'numeric'})}</span></div><section class="hero"><div class="hero-copy"><div class="hero-tag"><span></span> Campus workspace</div><h2>Welcome back, ${escape(account.name.split(' ')[0])}.</h2><p>${S.appointments?`You have <b>${todayAp().length} appointments</b> on the schedule today.`:'Your hospital workspace is ready.'}</p>${S.writable.includes('appointments')?button('Book appointment','add:appointments'):button('View reports','reports','chart')}</div><div class="campus">${I('pin',12)} ${escape(S.hospital.city)} campus</div></section><div class="section-label"><h2>At a glance</h2><span class="live"><i></i> Current overview</span></div>${stats()}<div class="dashboard-grid">${S.appointments?`<section class="panel"><div class="panel-head"><div><h2>Today’s appointments</h2><p>${stamp(dt(),{weekday:'long',day:'numeric',month:'long'})}</p></div><button class="text-btn" data-nav="appointments">View all ${I('arrow',14)}</button></div>${scheduleTable(todayAp().slice(0,5))}</section>`:''}<section class="panel quick"><div class="panel-head"><div><h2>Quick actions</h2><p>Common workspace tasks</p></div></div>${tasks.map(([k,t,d,c])=>`<button class="quick-item" data-act="add:${k}"><span class="stat-icon ${c}">${I(k,19)}</span><span><b>${t}</b><small>${d}</small></span>${I('chevron',14)}</button>`).join('')}</section></div>`
}


const columns={prescriptions:['patient','medicine','doctor','date','status'],encounters:['patient','doctor','date','reason','follow_up'],patients:['name','phone','dob','gender','blood'],appointments:['patient','doctor','date','time','status'],doctors:['name','department','phone'],admissions:['patient','doctor','date','bed','status'],laboratory:['patient','test','doctor','date','status'],pharmacy:['name','quantity','unit','reorder','price'],billing:['patient','description','date','amount','status'],staff:['name','email','role','active'],audit:['actor','action','kind','record_id','created_at'],hospitals:['name','city','staff_count','patient_count','occupied','capacity']}
const actions={prescriptions:'Write prescription',encounters:'Record visit',patients:'Register patient',appointments:'Book appointment',doctors:'Add doctor',admissions:'Admit patient',laboratory:'Order lab test',pharmacy:'Add stock item',billing:'Create invoice',staff:'Add staff member',hospitals:'Add hospital'}
function readable(k,r,f){
 if(f==='patient'||f==='doctor')return find(f+'s',r[f])?.name||r[f+'_name']||'Unknown'
 if(f==='care_source')return r.appointment_id?'Appointment #'+r.appointment_id:r.admission_id?'Admission #'+r.admission_id:'Earlier record · visit unavailable'
 if(f==='item')return r.medicine||''
 if(['date','dob','follow_up'].includes(f))return r[f]?dateLabel(r[f]):''
 if(f==='time')return timeStr(r[f])
 if(['price','amount'].includes(f))return money(r[f])
 if(f==='active')return Number(r.active)?'Active':'Disabled'
 return r[f]??''
}
function visibleRows(k){
 return (S[k]||[]).filter(r=>(!filter||[r.status,r.department,r.role,r.gender].includes(filter))&&[rid(k,r),...columns[k].map(f=>readable(k,r,f))].join(' ').toLowerCase().includes(term.toLowerCase()))
}
function rowTable(k){
 const matches=visibleRows(k),cols=columns[k],pages=Math.max(1,Math.ceil(matches.length/25));page=Math.min(page,pages);const rows=matches.slice((page-1)*25,page*25)
 return `<div class="scroll"><table><thead><tr>${cols.map(f=>'<th>'+label(f)+'</th>').join('')}${k!=='audit'?'<th></th>':''}</tr></thead><tbody>${rows.map(r=>`<tr>${cols.map((f,i)=>{let v=readable(k,r,f);return '<td>'+(f==='status'||f==='active'?pill(v):i===0?`<div class="patient-cell">${['name','patient'].includes(f)?avatar(v,r.id):''}<span><b>${escape(v)}</b>${S.definitions[k]?'<small>'+rid(k,r)+'</small>':''}</span></div>`:escape(v))+'</td>'}).join('')}${k==='audit'?'':`<td><button class="text-btn" data-edit="${k}" data-id="${r.id}">${k==='hospitals'?(r.id==S.hospital.id?'Current':'Open'):k==='staff'?'Manage':'View'} ${I('chevron',13)}</button></td>`}</tr>`).join('')}</tbody></table></div>${rows.length?'':'<p class="empty">No records found.</p>'}<div class="table-foot">${matches.length} record${matches.length===1?'':'s'}${pages>1?`<div class="pager"><button data-act="prev" ${page===1?'disabled':''}>Previous</button><span>${page} / ${pages}</span><button data-act="next" ${page===pages?'disabled':''}>Next</button></div>`:''}</div>`
}
function directory(k){
 const values=S.definitions[k]?.choices||{},opts=values.status||values.department||values.gender||(k==='staff'?[...new Set(S.staff.map(r=>r.role))]:[])
 return `<div class="page-title"><div><div class="eyebrow"><i></i> ${k==='hospitals'?'Platform administration':escape(S.hospital.name)}</div><h1>${titles[k]}</h1></div>${(S.writable.includes(k)||['staff','hospitals'].includes(k))?button(actions[k],'add:'+k):''}</div><section class="panel"><div class="list-tools"><label class="searchfield">${I('search',16)}<input id="query" placeholder="Search ${titles[k].toLowerCase()}" value="${escape(term)}"></label>${opts.length?`<select id="filter" aria-label="Filter records"><option value="">All ${values.status?'statuses':k==='doctors'?'departments':k==='staff'?'roles':'genders'}</option>${opts.map(v=>'<option '+(filter===v?'selected':'')+'>'+escape(v)+'</option>').join('')}</select>`:''}${button('Export','export','download','secondary')}</div><div id="rows">${rowTable(k)}</div></section>`
}
function reportItems(){
 const result=[]
 if(S.patients)result.push(['Registered patients',S.patients.length])
 if(S.appointments)for(const v of S.definitions.appointments.choices.status)result.push(['Appointments · '+v,todayAp().filter(r=>r.status===v).length])
 if(S.admissions)result.push(['Occupied beds',S.admissions.filter(r=>r.status==='Admitted').length],['Total beds',Number(S.hospital.capacity)])
 if(S.billing)for(const v of ['Paid','Unpaid'])result.push([v+' invoices today (BDT)',S.billing.filter(r=>r.date===dt()&&r.status===v).reduce((a,r)=>a+Number(r.amount),0)])
 if(S.pharmacy)result.push(['Stock items below or at reorder level',S.pharmacy.filter(r=>+r.quantity<=+r.reorder).length])
 return result
}
function content(){document.title=titles[tab]+' | Carewell';$('#content').innerHTML=tab==='dashboard'?dashboard():tab==='reports'?`<div class="page-title"><div><div class="eyebrow"><i></i> ${escape(S.hospital.name)}</div><h1>Operational reports</h1></div>${button('Export report','export','download','secondary')}</div>${stats()}<section class="panel"><div class="panel-head"><div><h2>Daily summary</h2><p>${dateLabel(dt())}</p></div></div>${reportItems().map(([l,v])=>'<div class="summary"><span>'+l+'</span><b>'+v+'</b></div>').join('')}</section>`:directory(tab)}
function goto(k){if(!available(k))return;tab=k;location.hash=k;term='';filter='';page=1;modal.close();shell();window.scrollTo(0,0)}
function openModal(title,body){modal.innerHTML=`<div class="dialog-head"><h2>${escape(title)}</h2><button class="icon" data-act="close" aria-label="Close">${I('close')}</button></div>${body}`;if(!modal.open)modal.showModal()}
function field(f,val,options,required=true){
 const req=required?'required':'',name=escape(f),value=escape(val)
 let input
 if(options)input=`<select name="${name}" ${req}>${(!required||!val)?'<option value="">Select…</option>':''}${options.map(x=>{let [v,t]=Array.isArray(x)?x:[x,x];return `<option value="${escape(v)}" ${String(val)===String(v)?'selected':''}>${escape(t)}</option>`}).join('')}</select>`
 else if(['notes','result','address','description','findings','plan','instructions'].includes(f))input=`<textarea name="${name}" rows="2" ${req}>${value}</textarea>`
 else{const type={follow_up:'date',dob:'date',date:'date',time:'time',email:'email',password:'password',quantity:'number',reorder:'number',amount:'number',price:'number',capacity:'number',phone:'tel'}[f]||'text';input=`<input type="${type}" name="${name}" value="${value}" ${req} ${type==='number'?'min="0" step="'+(['amount','price'].includes(f)?'0.01':'1')+'"':''} ${f==='dob'?'max="'+dt()+'"':''} ${f==='password'?'minlength="12" maxlength="72" autocomplete="new-password"':''}>`}
 return `<label class="formfield ${['notes','result','address','description'].includes(f)?'wide':''}"><span>${label(f)} ${required?'<em>*</em>':''}</span>${input}</label>`
}
function prescriptionForm(chosenVisit){
 const visits=S.prescribing_visits||[]
 if(!visits.length){
  openModal('Write prescription','<p class="form-note">Start a consultation from your appointment queue. Active inpatient assignments also appear here.</p><div class="dialog-foot"><button class="primary" data-nav="appointments">Open appointments</button></div>')
  return
 }
 const options=visits.filter(v=>!chosenVisit||v.visit===chosenVisit).map(v=>{
  const p=find('patients',v.patient)
  return [v.visit,(p?.name||'Patient')+' · '+rid('patients',{id:v.patient})+' · '+v.visit+' · '+dateLabel(v.date)]
 })
 if(!options.length){notify('This visit is no longer available.');return}
 openModal('Write prescription',`<form id="recordForm" data-kind="prescriptions"><div class="fields"><div class="wide">${field('visit',chosenVisit||'',options)}</div>${field('item','',S.medicines.map(m=>[m.id,m.name+' · '+m.unit]))}${field('quantity','').replace('min="0"','min="1"')}<div class="wide">${field('instructions','')}</div></div><p class="error" role="alert"></p><div class="dialog-foot"><button type="button" class="secondary" data-act="close">Cancel</button><button class="primary">Issue prescription</button></div></form>`)
}
function careTimeline(id){
 const entries=[]
 for(const k of ['appointments','admissions','encounters','laboratory','prescriptions']){
  for(const r of S[k]||[])if(r.patient==id)entries.push({k,r})
 }
 entries.sort((a,b)=>b.r.date.localeCompare(a.r.date)||b.r.id-a.r.id)
 return '<h3>Care timeline</h3>'+(entries.map(({k,r})=>`<button class="result" data-edit="${k}" data-id="${r.id}">${I(k==='prescriptions'?'pharmacy':k)}<span><b>${escape(r.medicine||r.test||r.reason||r.type||r.bed)}</b><small>${dateLabel(r.date)} · ${titles[k]} · ${escape(readable(k,r,'doctor'))}</small></span>${r.status?pill(r.status):''}</button>`).join('')||'<p class="muted">No care records yet.</p>')
}
function form(k,r){
 if(k==='prescriptions'){prescriptionForm();return}
 const def=S.definitions[k],isHospital=k==='hospitals',isStaff=k==='staff'
 let inputs
 if(isHospital||isStaff){inputs=(isHospital?['hospital','city','capacity','name','email','password']:['name','email','role','password']).map(f=>field(f,f==='capacity'?'24':'',f==='role'?['Reception','Clinician','Pharmacist',...(account.role==='Super Admin'?['Administrator']:[])]:null)).join('')}
 else inputs=def.fields.map(f=>{
 const opts=f==='item'?S.medicines.map(m=>[m.id,m.name+' · '+m.unit]):f==='patient'||f==='doctor'?S[f+'s'].map(p=>[p.id,p.name]):def.choices?.[f]
 const val=r?.[f]??(f==='doctor'&&account.role==='Doctor'?S.doctors[0].id:f==='date'?dt():['status','type','unit'].includes(f)?opts?.[0]:'')
 if(k==='pharmacy'&&r&&f==='quantity')return field(f,val,null).replace('<input ','<input readonly ')
 return field(f,f==='time'?String(val).slice(0,5):val,opts,def.required.includes(f))
 }).join('')
 openModal(r?'Edit '+singular[k]:actions[k],`<form id="recordForm" data-kind="${k}" data-id="${r?.id||''}" data-version="${r?.version||''}">${isHospital?'<p class="form-note">Enter the hospital details and its first administrator’s name, email and password.</p>':''}<div class="fields">${inputs}</div><p class="error" role="alert"></p><div class="dialog-foot"><button type="button" data-act="close" class="secondary">Cancel</button><button class="primary">Save ${singular[k]}</button></div></form>`)
}
function detail(k,id){
 const r=find(k,id);if(!r)return
 if(k==='hospitals')return
 let cols=S.definitions[k]?.fields||columns[k];if(k==='prescriptions')cols=[...cols,'care_source','status'];if(account.role==='Patient')cols=cols.filter(f=>Object.hasOwn(r,f)||f==='care_source');
 const linked=S.portal_links&&['patients','doctors'].includes(k)&&S.portal_links.some(l=>l[k==='patients'?'patient':'doctor']==id)
 const more=k==='patients'?careTimeline(id):''
 const manageStaff=k==='staff'&&r.id!=account.id&&r.role!=='Super Admin'&&(account.role==='Super Admin'||r.role!=='Administrator')
 openModal(k==='staff'?'Staff account':label(singular[k])+' details',`<div class="detail"><div class="eyebrow">${escape(S.hospital.name)} · ${rid(k,r)}</div><dl>${cols.map(f=>`<div><dt>${label(f)}</dt><dd>${escape(readable(k,r,f)||'—')}</dd></div>`).join('')}</dl>${more}${k==='pharmacy'?'<h3>Stock movements</h3>'+(S.movements.filter(m=>m.item==id).map(m=>'<div class="summary"><span>'+escape(m.direction)+' '+Number(m.quantity)+' · '+escape(m.reference)+'</span><b>'+Number(m.balance)+' left</b></div>').join('')||'<p class="muted">No movements recorded.</p>'):''}</div><div class="dialog-foot">${k==='pharmacy'?button('Move stock','stock:'+id,'layers','secondary'):''}${S.portal_links&&['patients','doctors'].includes(k)&&!linked?button('Create portal login','link:'+k+':'+id,'key','secondary'):''}${k==='appointments'&&account.role==='Doctor'&&r.status==='In progress'?button('Write prescription','visitRx:appointment-'+id,'edit'):''}${k==='appointments'&&account.role==='Patient'&&r.status==='Scheduled'?button('Cancel appointment','confirmCancel:'+id,'close','secondary'):''}${k==='prescriptions'&&account.role==='Doctor'&&r.status==='Issued'?button('Withdraw prescription','confirmWithdraw:'+id,'close','secondary'):''}${k==='appointments'&&account.role==='Doctor'&&r.date<=dt()&&['Scheduled','Checked in','In progress'].includes(r.status)?button(r.status==='In progress'?'Complete consultation':'Start consultation','consult:'+id+':'+(r.status==='In progress'?'Completed':'In progress'),'check'):''}${k==='prescriptions'&&account.role==='Pharmacist'&&r.status==='Issued'?button('Dispense medicine','dispense:'+id,'check'):''}${['prescriptions','laboratory'].includes(k)?button('Print','print','billing','secondary'):''}${k==='billing'?button('Print invoice','print','billing','secondary'):''}${manageStaff?button(Number(r.active)?'Disable account':'Enable account','staffStatus:'+id,'key','secondary'):''}${S.writable.includes(k)&&k!=='prescriptions'?button('Edit '+singular[k],'modify:'+k+':'+id,'edit'):''}</div>`)
}
async function switchHospital(id){await api('switch',{hospital:id});await refresh();goto('dashboard');notify('Hospital workspace opened')}
async function refresh(){S=await api('state')}
function exportData(){let grid=tab==='reports'?[['Measure','Value'],...reportItems()]:[columns[tab].map(label),...visibleRows(tab).map(r=>columns[tab].map(f=>readable(tab,r,f)))]
 const csv=grid.map(row=>row.map(x=>{let v=String(x);if(/^[=+@\-\t\r]/.test(v))v="'"+v;return '"'+v.replaceAll('"','""')+'"'}).join(',')).join('\r\n')
 const url=URL.createObjectURL(new Blob(['\uFEFF'+csv],{type:'text/csv;charset=utf-8'}));const a=document.createElement('a');a.href=url;a.download='carewell-'+tab+'-'+dt()+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000)}
function searchResults(q){
 let items=[];for(const k of Object.keys(S.definitions)){if(!S[k])continue;for(const r of S[k]){let title=r.name||find('patients',r.patient)?.name||rid(k,r);if((title+' '+rid(k,r)+' '+(r.test||'')+' '+(r.description||'')).toLowerCase().includes(q.toLowerCase()))items.push([k,r,title])}}
 return items.slice(0,30).map(([k,r,t])=>`<button class="result" data-edit="${k}" data-id="${r.id}">${I(k)}<span><b>${escape(t)}</b><small>${titles[k]} · ${rid(k,r)}</small></span>${I('chevron',14)}</button>`).join('')||'<p class="empty">No matching records.</p>'
}
async function act(v){const [a,k,id]=v.split(':')
 if(a==='prev'||a==='next'){page+=a==='prev'?-1:1;$('#rows').innerHTML=rowTable(tab)}
 if(a==='portal'){
  if(!session.demo){showLogin(k);return}
  await api('login',{demo:true,portal:k});history.replaceState(null,'',location.pathname);await boot();return
 }
 if(a==='signin'){showLogin(k);return}
 if(a==='patientBook')openModal('Book appointment',`<form id="patientBook"><div class="fields">${field('doctor','',S.doctors.map(d=>[d.id,d.name]))}${field('date',dt())}${field('time','')}${field('type','Consultation',S.definitions.appointments.choices.type)}</div><p class="error"></p><div class="dialog-foot"><button class="primary">Book appointment</button></div></form>`)
 if(a==='link'){const r=find(k,id);openModal('Create portal login',`<form id="portalLink" data-role="${k==='patients'?'Patient':'Doctor'}" data-profile="${id}"><p class="form-note">Create access for ${escape(r.name)}.</p><div class="fields">${field('email','')}${field('password','')}</div><p class="error"></p><div class="dialog-foot"><button class="primary">Create login</button></div></form>`)}
 if(a==='consult'){await api('consult',{id:k,status:id});await refresh();shell();detail('appointments',k);return}
 if(a==='visitRx')prescriptionForm(k)
 if(a==='confirmCancel'||a==='confirmWithdraw'){
  const booking=a==='confirmCancel',record=find(booking?'appointments':'prescriptions',k)
  const title=booking?'Cancel appointment':'Withdraw prescription'
  openModal(title,`<form id="careChange" data-action="${booking?'cancelBooking':'withdraw'}" data-id="${record.id}"><p class="form-note">${booking?'Cancel the appointment on '+dateLabel(record.date)+' at '+timeStr(record.time)+'?':'Withdraw '+escape(record.medicine)+' for '+escape(record.patient_name)+'? The pharmacy will no longer be able to dispense it.'}</p><p class="error"></p><div class="dialog-foot"><button type="button" class="secondary" data-act="close">Go back</button><button class="primary">${title}</button></div></form>`)
 }
 if(a==='rxQueue')goto('prescriptions')
 if(a==='dispense'){const rx=find('prescriptions',k);openModal('Confirm dispensing',`<form id="dispense" data-id="${rx.id}"><p class="form-note">Issue ${rx.quantity} unit(s) of ${escape(rx.medicine)} for ${escape(rx.patient_name)}?</p><p class="error"></p><div class="dialog-foot"><button class="primary">Confirm dispensing</button></div></form>`)}
 if(a==='add')form(k)
 if(a==='stock'){const r=find('pharmacy',k);openModal('Move stock · '+r.name,`<form id="stockForm" data-item="${r.id}"><div class="fields">${field('direction','Receive',['Receive','Issue'])}${field('quantity','').replace('min="0"','min="1"')}${field('reference','')}</div><p class="error"></p><div class="dialog-foot"><button class="primary">Record movement</button></div></form>`)}
 if(a==='modify')form(k,find(k,id))
 if(a==='fillDemo'){
  const creds={
   'Super Admin':['golam.rabbi@carewell.bd','Carewell@2026#Admin'],
   'Patient':['riyad@carewell.bd','Carewell@2026#Demo'],
   'Doctor':['dr.nasim@carewell.bd','Carewell@2026#Demo'],
   'Pharmacist':['tanvir@carewell.bd','Carewell@2026#Demo']
  }[k];
  const f=$('#login');
  if(f&&creds){f.email.value=creds[0];f.password.value=creds[1];}
 }
 if(a==='close')modal.close()
 if(a==='menu')$('.layout').classList.toggle('open')
 if(a==='reports')goto('reports')
 if(a==='export')exportData()
 if(a==='print')window.print()
 if(a==='staffStatus'){const r=find('staff',k);await api(a,{id:r.id,active:Number(r.active)?0:1});await refresh();modal.close();shell();notify('Account updated')}
 if(a==='search'){openModal('Search workspace',`<div class="search-modal"><label class="searchfield">${I('search')}<input id="globalQuery" autofocus placeholder="Patient, doctor or record ID"></label><div id="results">${searchResults('')}</div></div>`);$('#globalQuery').focus()}
 if(a==='alerts'){const low=S.pharmacy?.filter(r=>+r.quantity<=+r.reorder)||[],labs=S.laboratory?.filter(r=>r.status==='Requested')||[];openModal('Notifications',`<div class="detail">${[...low.map(r=>['pharmacy',r,'Low stock · '+r.name,r.quantity+' '+r.unit.toLowerCase()+' remaining']),...labs.map(r=>['laboratory',r,'Lab order requested',r.test])].map(([k,r,t,d])=>`<button class="result" data-edit="${k}" data-id="${r.id}">${I(k)}<span><b>${escape(t)}</b><small>${escape(d)}</small></span>${I('chevron',14)}</button>`).join('')||'<p class="empty">You’re all caught up.</p>'}</div>`)}
 if(a==='logout'){await api('logout',{});sessionStorage.setItem('signedout','1');account=null;S={};await boot(false)}
 
}
document.addEventListener('click',async e=>{const el=e.target.closest('button');if(!el)return;try{if(el.dataset.nav)goto(el.dataset.nav);else if(el.dataset.edit){if(el.dataset.edit==='hospitals')await switchHospital(el.dataset.id);else detail(el.dataset.edit,el.dataset.id)}else if(el.dataset.act)await act(el.dataset.act)}catch(err){notify(err.message)}})
document.addEventListener('input',e=>{if(e.target.id==='query'){term=e.target.value;page=1;$('#rows').innerHTML=rowTable(tab)}if(e.target.id==='globalQuery')$('#results').innerHTML=searchResults(e.target.value)})
document.addEventListener('change',e=>{if(e.target.id==='filter'){filter=e.target.value;page=1;$('#rows').innerHTML=rowTable(tab)}})
document.addEventListener('submit',async e=>{
 e.preventDefault();const f=e.target,b=e.submitter,d=Object.fromEntries(new FormData(f));if(b)b.disabled=true
 try{if(f.id==='login'){await api('login',f.dataset.role?{...d,portal:f.dataset.role}:d);modal.close();history.replaceState(null,'',location.pathname);await boot();return}
 if(f.id==='careChange'){await api(f.dataset.action,{id:f.dataset.id});await refresh();modal.close();shell();notify('Record updated');return}
 if(['portalLink','dispense','patientBook'].includes(f.id)){
  const action={portalLink:'portalAccount',dispense:'dispense',patientBook:'patientBook'}[f.id];
  await api(action,{...d,...f.dataset});await refresh();modal.close();shell();notify(f.id==='portalLink'?'Portal login created':f.id==='dispense'?'Medicine dispensed':'Appointment booked');return
 }
 if(f.id==='stockForm'){await api('stock',{...d,item:f.dataset.item});await refresh();shell();detail('pharmacy',f.dataset.item);notify('Stock movement recorded');return}
 const {kind,id,version}=f.dataset;await api(['staff','hospitals'].includes(kind)?kind:'save',{...d,kind,id,version});await refresh();modal.close();shell();notify(label(singular[kind])+' saved')
 }catch(err){const el=f.querySelector('.error');if(el)el.textContent=err.message;else notify(err.message)}finally{if(b)b.disabled=false}
})
window.addEventListener('hashchange',()=>{const k=location.hash.slice(1)||'dashboard';if(account&&available(k)&&tab!==k)goto(k)})
document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'&&account){e.preventDefault();act('search')}})
modal.addEventListener('click',e=>{if(e.target===modal&&e.offsetX>=0&&(e.offsetX>modal.clientWidth||e.offsetY>modal.clientHeight))modal.close()})
const portals=[
 ['Patient','patients','mint','View your reports, prescriptions and appointments.'],
 ['Doctor','doctors','blue','See your patients, record visits and issue prescriptions.'],
 ['Pharmacist','pharmacy','purple','Review prescriptions, dispense medicines and manage stock.'],
 ['Super Admin','hospitals','orange','Manage hospitals, staff access and operations.']
]
function portalEntry(){
 document.title='Choose your portal | Carewell'
 app.innerHTML=`<main class="portal-entry"><div class="entry-head">${brand}<button class="secondary" data-act="signin">Account sign in ${I('arrow',15)}</button></div><div class="entry-layout"><div class="entry-cover"><div><span class="eyebrow">Carewell Medical Center</span><h1>Hospital portal</h1><p>Access your care records or hospital workspace.</p></div></div><section class="entry-options"><h2>Choose your portal</h2><p>${session.demo?'Select a role to explore its local demo.':'Select a role to sign in to your account.'}</p>${portals.map(([n,i,c,d])=>`<button class="portal-choice" data-act="portal:${n}"><span class="stat-icon ${c}">${I(i,23)}</span><span><strong>${n}</strong><small>${d}</small></span>${I('chevron',16)}</button>`).join('')}<button class="text-btn" data-act="signin:Staff">Other hospital staff ${I('arrow',14)}</button></section></div></main>`
}
function showLogin(role){
 const demoRoles=['Patient','Doctor','Pharmacist','Super Admin'];
 const fillBtns=demoRoles.includes(role)
  ? `<button type="button" class="secondary" data-act="fillDemo:${escape(role)}">Fill demo credentials</button>`
  : `<div class="fields" style="margin-top:10px;gap:6px">${demoRoles.map(r=>`<button type="button" class="secondary" style="padding:6px 10px;font-size:12px" data-act="fillDemo:${escape(r)}">Fill ${escape(r)}</button>`).join('')}</div>`;
 openModal(role?role+' sign in':'Account sign in',`<form id="login" data-role="${escape(role||'')}"><div class="fields"><label class="formfield wide">Email<input required type="email" autocomplete="username" name="email"></label><label class="formfield wide">Password<input required type="password" autocomplete="current-password" name="password"></label></div>${demoRoles.includes(role)?'':fillBtns}<p class="error"></p><div class="dialog-foot">${demoRoles.includes(role)?fillBtns:''}<button class="primary">Sign in</button></div></form>`)
}
function portalHome(){
 const role=account.role,patient=role==='Patient',doctor=role==='Doctor'
 const heading=patient?'My health records':doctor?'Doctor workspace':'Pharmacy workspace'
 const cards=patient?[['laboratory','My lab reports'],['prescriptions','My prescriptions'],['appointments','My appointments'],['billing','My invoices']]:doctor?[['appointments','My appointments'],['patients','Assigned patients'],['encounters','Clinical visits'],['prescriptions','Prescriptions']]:[['prescriptions','Prescription queue'],['pharmacy','Inventory items']]
 const listKey=patient?'laboratory':doctor?'appointments':'prescriptions'
 const rows=patient?S.laboratory:doctor?todayAp():S.prescriptions.filter(r=>r.status==='Issued')
 return `<div class="page-title"><div><div class="eyebrow"><i></i>${escape(S.hospital.name)}</div><h1>${heading}</h1></div><span class="datebox">${dateLabel(dt())}</span></div><section class="hero"><div class="hero-copy"><div class="hero-tag"><span></span>${role} portal</div><h2>Welcome, ${escape(account.name)}.</h2><p>${patient?'Your care team’s reports and prescriptions.':doctor?'Review your appointments and document patient care.':'Review issued prescriptions and record medicine dispensing.'}</p>${patient?button('Book appointment','patientBook','appointments'):doctor?button('Write prescription','add:prescriptions','edit'):button('Review prescriptions','rxQueue','pharmacy')}</div></section><div class="section-label"><h2>${patient?'My records':'Workspace'}</h2></div><div class="stats">${cards.map(([k,title],i)=>stat(k,title,S[k].length,'Open '+titles[k].toLowerCase(),['mint','blue','purple','orange'][i],k==='prescriptions'?'pharmacy':k)).join('')}</div><section class="panel"><div class="panel-head"><h2>${patient?'Published lab reports':doctor?'Today’s appointments':'Ready to dispense'}</h2><button class="text-btn" data-nav="${listKey}">View all ${I('arrow',14)}</button></div>${rows.slice(0,8).map(r=>`<button class="result portal-record" data-edit="${listKey}" data-id="${r.id}"><span class="stat-icon mint">${I(patient?'laboratory':doctor?'appointments':'pharmacy')}</span><span><b>${escape(patient?r.test:doctor?readable(listKey,r,'patient'):r.medicine)}</b><small>${escape(doctor?timeStr(r.time):dateLabel(r.date))}${role==='Pharmacist'?' · '+escape(r.patient_name):''}</small></span>${I('chevron',15)}</button>`).join('')||'<p class="empty">No records here yet.</p>'}</section>`
}
async function boot(){
 session=await api('session');account=session.account
 if(!account){portalEntry();return}
 await refresh();const desired=location.hash.slice(1);tab=available(desired)?desired:'dashboard';shell()
}
boot().catch(e=>{app.innerHTML='<div class="empty"><h2>Workspace unavailable</h2><p>'+escape(e.message)+'</p></div>'})


