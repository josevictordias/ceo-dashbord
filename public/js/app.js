const SK='ceo_v3';
const MNS=['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
let cw=0;// current week tab

let S={
  month:'',
  ov:{profit:'',revenue:'',ads:''},
  sections:[
    {id:'ev',label:'Métricas Perenes',metrics:[
      {id:'e1',name:'Receita',target:'',weeks:['','','','',''],owner:''},
      {id:'e2',name:'Caixa Recebido',target:'',weeks:['','','','',''],owner:''},
      {id:'e3',name:'Receita por Funcionário',target:'',weeks:['','','','',''],owner:''}
    ]},
    {id:'ns',label:'Norte-Estrela',metrics:[
      {id:'n1',name:'',target:'',weeks:['','','','',''],owner:''},
      {id:'n2',name:'',target:'',weeks:['','','','',''],owner:''},
      {id:'n3',name:'',target:'',weeks:['','','','',''],owner:''}
    ]},
    {id:'mk',label:'Marketing',metrics:[
      {id:'m1',name:'',target:'',weeks:['','','','',''],owner:''},
      {id:'m2',name:'',target:'',weeks:['','','','',''],owner:''}
    ]},
    {id:'sl',label:'Vendas',metrics:[
      {id:'s1',name:'',target:'',weeks:['','','','',''],owner:''},
      {id:'s2',name:'',target:'',weeks:['','','','',''],owner:''}
    ]},
    {id:'pr',label:'Produto',metrics:[
      {id:'p1',name:'',target:'',weeks:['','','','',''],owner:''},
      {id:'p2',name:'',target:'',weeks:['','','','',''],owner:''}
    ]}
  ],
  wDates:['','','','',''],
  roi:{price:'',target:''},
  hist:{},// {year:{metricId:{month:{w0,w1,w2,w3,w4,target}}}}
  notes:{ideas:'',plans:'',learn:'',blocks:'',northstar:'',initiatives:'',decisions:''}
};

function uid(){return 'x'+Math.random().toString(36).slice(2,8)}
function esc(s){return(s||'').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;')}
function setTxt(id,v){const e=document.getElementById(id);if(e)e.textContent=v}
function fmtM(v){const n=parseFloat(String(v||'').replace(/[^\d.\-]/g,''));return isNaN(n)?'R$ —':'R$ '+n.toLocaleString('pt-BR')}

/* ── UI INTERACTIONS ── */
function toggleSidebar() {
  const sb = document.querySelector('.sidebar');
  if (sb) {
    sb.classList.toggle('collapsed');
  }
}

function toggleAcc(btn) {
  const group = btn.parentElement;
  const body = group.querySelector('.acc-body');
  const isOpening = !btn.classList.contains('open');
  
  btn.classList.toggle('open');
  if (body) {
    body.classList.toggle('open');
  }
}

function calcSt(a,t,inverted=false){
  const av=parseFloat(String(a||'').replace(/[^\d.\-]/g,'')),tv=parseFloat(String(t||'').replace(/[^\d.\-]/g,''));
  if(isNaN(av)||isNaN(tv)||tv===0)return'na';
  if(inverted){
    const p=av/tv;
    if(p<=1)return'green';
    if(p<=1.1)return'blue';
    if(p<=1.2)return'yellow';
    if(p<=1.4)return'orange';
    return'red';
  }
  const p=av/tv;
  if(p>=1)return'green';if(p>=0.9)return'blue';if(p>=0.75)return'yellow';if(p>=0.5)return'orange';return'red';
}
function wSum(ws){return ws.reduce((a,v)=>{const n=parseFloat(v);return a+(isNaN(n)?0:n)},0)}
function calcStW(ws,t,inverted=false){return calcSt(wSum(ws),t,inverted)}
function pctW(ws,t){const s=wSum(ws),tv=parseFloat(String(t||'').replace(/[^\d.\-]/g,''));if(isNaN(s)||isNaN(tv)||tv===0)return 0;return Math.min(100,Math.round(s/tv*100))}
function stInfo(s){
  const m={green:{l:'No Alvo',c:'b-green',d:'var(--green)'},blue:{l:'Quase Lá',c:'b-blue',d:'var(--blue)'},yellow:{l:'Atenção',c:'b-yellow',d:'var(--yellow)'},orange:{l:'Em Risco',c:'b-orange',d:'var(--orange)'},red:{l:'Crítico',c:'b-red',d:'var(--red)'},na:{l:'—',c:'b-na',d:'var(--text3)'}};
  return m[s]||m.na;
}
function dotC(s){return{green:'var(--green)',blue:'var(--blue)',yellow:'var(--yellow)',orange:'var(--orange)',red:'var(--red)',na:'var(--text3)'}[s]||'var(--text3)'}

/* ── METRICS RENDER ── */
function renderMetrics(){
  const con=document.getElementById('sec-container');
  con.innerHTML='';
  S.sections.forEach((sec,si)=>{
    const bl=document.createElement('div');bl.className='sec-block';
    bl.innerHTML=`
    <div class="sec-hdr">
      <div class="sec-ico"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
      <input class="sec-name" value="${esc(sec.label)}" placeholder="Categoria..." onchange="S.sections[${si}].label=this.value;save()" oninput="S.sections[${si}].label=this.value">
      <div class="sec-acts">
        <button class="ico-btn" onclick="addMetric(${si})"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></button>
        <button class="ico-btn" onclick="delSection(${si})"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6M9 6V4h6v2"/></svg></button>
      </div>
    </div>
    <table class="mtab">
      <colgroup><col style="width:24%"><col style="width:11%"><col style="width:10%"><col style="width:18%"><col style="width:10%"><col style="width:10%"><col style="width:14%"><col style="width:20px"></colgroup>
      <thead><tr>
        <th class="mth">Métrica</th>
        <th class="mth r">Semana atual</th>
        <th class="mth r">Meta mensal</th>
        <th class="mth">Progresso acumulado</th>
        <th class="mth c">Status</th>
        <th class="mth r">Acumulado</th>
        <th class="mth">Responsável</th>
        <th class="mth"></th>
      </tr></thead>
      <tbody id="tb-${si}"></tbody>
    </table>
    <div><button class="add-m-btn" onclick="addMetric(${si})"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Adicionar métrica</button></div>`;
    con.appendChild(bl);
    const tb=document.getElementById('tb-'+si);
    sec.metrics.forEach((m,mi)=>{
      const wv=m.weeks[cw]||'';
      const p=pctW(m.weeks,m.target);
      const sm=wSum(m.weeks);
      const st=calcStW(m.weeks,m.target,m.inverted);
      const si2=stInfo(st);const pc=dotC(st);
      const tr=document.createElement('tr');tr.className='mtr';
      tr.innerHTML=`
        <td class="mtd"><div class="mnc"><div class="mdot" style="background:${pc}"></div><input class="ci" value="${esc(m.name)}" placeholder="Nome..." onchange="S.sections[${si}].metrics[${mi}].name=this.value;save();fullRefresh()" oninput="S.sections[${si}].metrics[${mi}].name=this.value"> <button class="inv-btn ${m.inverted?'active':''}" onclick="toggleInv(${si},${mi})" title="Métrica de Teto (Menos é Melhor)"><svg viewBox="0 0 24 24"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><polyline points="8 3 3 3 3 8"/><line x1="3" y1="3" x2="9" y2="9"/></svg></button></div></td>
        <td class="mtd"><input class="ci num" value="${esc(wv)}" placeholder="0" onchange="S.sections[${si}].metrics[${mi}].weeks[${cw}]=this.value;rerender()" oninput="S.sections[${si}].metrics[${mi}].weeks[${cw}]=this.value"></td>
        <td class="mtd"><input class="ci num" value="${esc(m.target)}" placeholder="0" onchange="S.sections[${si}].metrics[${mi}].target=this.value;rerender()" oninput="S.sections[${si}].metrics[${mi}].target=this.value"></td>
        <td class="mtd"><div class="pw"><div class="prog-bar" style="flex:1"><div class="prog-fill" style="width:${p}%;background:${pc}"></div></div><span class="pct">${p}%</span></div></td>
        <td class="mtd" style="text-align:center"><span class="badge ${si2.c}"><span class="bd" style="background:${si2.d}"></span>${si2.l}</span></td>
        <td class="mtd" style="text-align:right;font-size:12px;color:var(--text2)">${sm>0?sm.toLocaleString('pt-BR'):'—'}</td>
        <td class="mtd"><input class="ci sm" value="${esc(m.owner)}" placeholder="Responsável..." onchange="S.sections[${si}].metrics[${mi}].owner=this.value;save()" oninput="S.sections[${si}].metrics[${mi}].owner=this.value"></td>
        <td class="mtd"><button class="del-rb" onclick="delMetric(${si},${mi})"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></td>`;
      tb.appendChild(tr);
    });
  });
  setTxt('period-mlbl',S.month||'—');
  const pd=document.getElementById('period-date');if(pd)pd.value=S.wDates[cw]||'';
}

function selWeek(w){cw=w;for(let i=0;i<5;i++)document.getElementById('pw'+i)?.classList.toggle('active',i===w);renderMetrics()}
function saveWDate(){const d=document.getElementById('period-date');if(d)S.wDates[cw]=d.value;save()}

/* ── DASHBOARD ── */
function updateAll(){
  let total=0,g=0,y=0,r=0;const crit=[];
  S.sections.forEach(sec=>sec.metrics.forEach(m=>{
    if(!m.name)return;total++;
    const st=calcStW(m.weeks,m.target,m.inverted);
    if(st==='green'||st==='blue')g++;
    else if(st==='yellow')y++;
    else if(st==='orange'||st==='red')r++;
    if(st==='orange'||st==='red')crit.push({...m,st,sec:sec.label});
  }));
  setTxt('kpi-total',total);setTxt('kpi-green',g);setTxt('kpi-yellow',y);setTxt('kpi-red',r);
  const b=document.getElementById('badge-red');if(b){b.textContent=r;b.style.display=r>0?'':'none'}
  // critical
  const cg=document.getElementById('crit-grid');
  if(cg){
    if(!crit.length){cg.innerHTML='<div style="color:var(--text3);font-size:12px;padding:8px 0">Nenhuma métrica crítica. Continue assim! 🎯</div>'}
    else{cg.innerHTML='';crit.forEach(m=>{const si2=stInfo(m.st);const p=pctW(m.weeks,m.target);const pc=dotC(m.st);const c=document.createElement('div');c.className='crit-card';c.style.borderLeft=`3px solid ${si2.d}`;c.innerHTML=`<div class="crit-name">${esc(m.name)}</div><div class="crit-sec">${esc(m.sec)}${m.owner?' · '+esc(m.owner):''}</div><div class="crit-foot"><span class="badge ${si2.c}" style="font-size:9px"><span class="bd" style="background:${si2.d}"></span>${si2.l}</span><span style="font-size:10px;color:var(--text3)">${p}%</span></div><div class="prog-bar"><div class="prog-fill" style="width:${p}%;background:${pc}"></div></div>`;cg.appendChild(c);})}
  }
  drawGauge(total,g,y,r);
  updateAlert(g,y,r,total);
  updOv();
  refreshHistSel();
}

async function askAI() {
  const bulb = document.getElementById('ai-bulb');
  const summary = document.getElementById('ai-summary');
  const status = document.getElementById('ai-status');
  
  if (!bulb || !summary) return;
  
  status.textContent = 'Analisando...';
  bulb.style.animation = 'pulse 1.5s infinite';
  
  try {
    const context = {
      sections: S.sections,
      ov: S.ov,
      month: S.month
    };
    
    const res = await fetch('../api/ai_agent.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ context })
    });
    
    const data = await res.json();
    bulb.style.animation = '';
    
    if (data.error) {
      status.textContent = 'Erro na análise';
      summary.textContent = data.error;
      return;
    }
    
    status.textContent = 'Análise Concluída';
    summary.innerHTML = data.choices[0].message.content.replace(/\n/g, '<br>');
  } catch (e) {
    bulb.style.animation = '';
    status.textContent = 'Erro de conexão';
    summary.textContent = 'Não foi possível falar com o Agente de IA.';
  }
}

function updOv(){
  const pi=document.getElementById('inp-profit'),ri=document.getElementById('inp-revenue'),ai=document.getElementById('inp-ads');
  if(pi&&document.activeElement!==pi)pi.value=S.ov.profit||'';
  if(ri&&document.activeElement!==ri)ri.value=S.ov.revenue||'';
  if(ai&&document.activeElement!==ai)ai.value=S.ov.ads||'';
  setTxt('ov-profit',fmtM(S.ov.profit));
  setTxt('ov-revenue',fmtM(S.ov.revenue));
  setTxt('ov-ads',fmtM(S.ov.ads));
  updRoi();
}

function updRoi(){
  const price = parseFloat(String(S.roi.price || '').replace(/[^\d.\-]/g,'')) || 0;
  const target = parseFloat(String(S.roi.target || '').replace(/[^\d.\-]/g,'')) || 0;
  const pi = document.getElementById('roi-price'), ti = document.getElementById('roi-target');
  if(pi && document.activeElement !== pi) pi.value = S.roi.price || '';
  if(ti && document.activeElement !== ti) ti.value = S.roi.target || '';
  
  if(price > 0 && target > 0) {
    const suggested = price / target;
    setTxt('roi-suggested-cac', fmtM(suggested));
  } else {
    setTxt('roi-suggested-cac', 'R$ 0,00');
  }
}

function applySmartGoals(){
  const price = parseFloat(String(S.roi.price || '').replace(/[^\d.\-]/g,'')) || 0;
  const target = parseFloat(String(S.roi.target || '').replace(/[^\d.\-]/g,'')) || 0;
  if(price <= 0 || target <= 0) { alert('Insira o preço e o ROI desejado primeiro.'); return; }
  
  const suggestedCac = price / target;
  let count = 0;
  
  S.sections.forEach(sec => {
    sec.metrics.forEach(m => {
      const name = m.name.toLowerCase();
      if(name.includes('cac') || name.includes('custo por lead') || name.includes('custo por reunião')) {
        m.target = Math.round(suggestedCac).toString();
        m.inverted = true; // Geralmente custos são métricas de teto
        count++;
      }
    });
  });
  
  if(count > 0) {
    saveToast();
    showPage('metrics');
  } else {
    alert('Nenhuma métrica de custo (CAC, Lead, Reunião) encontrada para atualizar.');
  }
}

/* ── GAUGE ── */
function drawGauge(total,g,y,r){
  const score=total===0?null:Math.round((g/total)*100);
  const cv=document.getElementById('gauge-c');
  const se=document.getElementById('gauge-score');
  const ste=document.getElementById('gauge-status');
  if(!cv)return;
  const ctx=cv.getContext('2d');
  const W=110,H=58,cx=55,cy=55,rad=44,sw=9;
  ctx.clearRect(0,0,W,H);
  // track segments
  const segs=[{col:'#f87171',s:0,e:0.33},{col:'#fbbf24',s:0.33,e:0.66},{col:'#4ade80',s:0.66,e:1}];
  segs.forEach(sg=>{
    ctx.beginPath();ctx.arc(cx,cy,rad,Math.PI+sg.s*Math.PI,Math.PI+sg.e*Math.PI);
    ctx.strokeStyle=sg.col+'33';ctx.lineWidth=sw+3;ctx.stroke();
    ctx.beginPath();ctx.arc(cx,cy,rad,Math.PI+sg.s*Math.PI,Math.PI+sg.e*Math.PI);
    ctx.strokeStyle=sg.col+'aa';ctx.lineWidth=sw;ctx.stroke();
  });
  if(score!==null){
    const ang=Math.PI+(score/100)*Math.PI;
    ctx.beginPath();ctx.moveTo(cx,cy);ctx.lineTo(cx+Math.cos(ang)*(rad-3),cy+Math.sin(ang)*(rad-3));
    ctx.strokeStyle='rgba(255,255,255,0.9)';ctx.lineWidth=2;ctx.lineCap='round';ctx.stroke();
    ctx.beginPath();ctx.arc(cx,cy,3,0,Math.PI*2);ctx.fillStyle='rgba(255,255,255,0.9)';ctx.fill();
    se.textContent=score+'%';
    if(score>=70){ste.textContent='🚀 Hora de acelerar!';ste.style.color='var(--green)'}
    else if(score>=40){ste.textContent='⚠️ Monitore de perto';ste.style.color='var(--yellow)'}
    else{ste.textContent='🛑 Freie e replaneie';ste.style.color='var(--red)'}
  }else{se.textContent='—';ste.textContent='Sem dados';ste.style.color='var(--text3)'}
}

/* ── ALERT ── */
function updateAlert(g,y,r,total){
  const bulb=document.getElementById('alert-bulb');
  const ttl=document.getElementById('alert-ttl');
  const sub=document.getElementById('alert-sub');
  const bars=document.getElementById('alert-bars');
  if(!ttl)return;
  if(total===0){ttl.textContent='Aguardando dados';ttl.style.color='var(--text)';sub.textContent='Preencha as métricas';return}
  const rp=r/total,gp=g/total;
  let bg,col,t,s,svg;
  if(rp>=0.4){
    bg='var(--red-bg)';col='var(--red)';t='🛑 Freie e replaneie';s=`${r} métricas críticas — ação urgente`;
    svg='<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:var(--red);fill:none;stroke-width:2;stroke-linecap:round"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
  }else if(gp>=0.7){
    bg='var(--green-bg)';col='var(--green)';t='🚀 Hora de acelerar!';s=`${g} de ${total} no alvo — força total`;
    svg='<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:var(--green);fill:none;stroke-width:2;stroke-linecap:round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>';
  }else{
    bg='var(--yellow-bg)';col='var(--yellow)';t='⚠️ Atenção necessária';s=`${y+r} métricas precisam de foco`;
    svg='<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:var(--yellow);fill:none;stroke-width:2;stroke-linecap:round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
  }
  bulb.style.background=bg;bulb.innerHTML=svg;
  ttl.textContent=t;ttl.style.color=col;
  sub.textContent=s;sub.style.color='var(--text3)';
  if(bars){
    bars.innerHTML='';
    const bd=[{v:g,c:'var(--green)'},{v:y,c:'var(--yellow)'},{v:r,c:'var(--red)'}];
    const mx=Math.max(...bd.map(x=>x.v),1);
    bd.forEach(b=>{const el=document.createElement('div');el.style.cssText=`width:24px;height:${Math.max(4,Math.round(b.v/mx*24))}px;background:${b.c};border-radius:3px 3px 0 0;opacity:.8`;bars.appendChild(el)});
    const lbl=document.createElement('div');lbl.style.cssText='font-size:9px;color:var(--text3);margin-left:4px;align-self:flex-end;padding-bottom:2px';
    lbl.textContent=`${g}🟢 ${y}🟡 ${r}🔴`;bars.appendChild(lbl);
  }
}

/* ── HISTORY ── */
function refreshHistSel(){
  const sel=document.getElementById('hist-sel');if(!sel)return;
  const prev=sel.value;
  sel.innerHTML='<option value="">— Selecione uma métrica —</option>';
  S.sections.forEach(sec=>sec.metrics.forEach(m=>{if(!m.name)return;const o=document.createElement('option');o.value=m.id;o.textContent=sec.label+' › '+m.name;sel.appendChild(o)}));
  if(prev)sel.value=prev;
}

function renderHist(){
  const wrap=document.getElementById('hist-wrap');if(!wrap)return;
  const yr=parseInt(document.getElementById('hist-year')?.value)||new Date().getFullYear();
  const mid=document.getElementById('hist-sel')?.value||'';
  if(!mid){wrap.innerHTML='<div style="color:var(--text3);font-size:13px;padding:20px 0;text-align:center">Selecione uma métrica acima para ver o histórico mensal.</div>';return}
  const now=new Date();const curYr=now.getFullYear();const curMo=now.getMonth();
  const hist=(S.hist[yr]||{})[mid]||{};
  // months to show: if past year show all 12; if current year show up to current month
  const lastMo=yr<curYr?11:curMo;
  // filter to only months that either have data OR are current year up to now
  const months=[];
  for(let m=0;m<=lastMo;m++){
    const md=hist[m];
    const hasData=md&&(md.w0||md.w1||md.w2||md.w3||md.w4||md.target);
    if(hasData||(yr===curYr&&m<=curMo))months.push(m);
  }
  if(!months.length){wrap.innerHTML='<div style="color:var(--text3);font-size:13px;padding:20px 0;text-align:center">Nenhum dado registrado ainda para este ano.</div>';return}
  const tw=document.createElement('div');tw.className='hist-wrap';
  const tbl=document.createElement('table');tbl.className='hist-tbl';
  tbl.innerHTML=`<thead><tr>
    <th class="hist-th lft" style="min-width:90px">Mês</th>
    <th class="hist-th" style="min-width:70px">Meta</th>
    <th class="hist-th">Semana 1</th><th class="hist-th">Semana 2</th><th class="hist-th">Semana 3</th><th class="hist-th">Semana 4</th><th class="hist-th">Restante</th>
    <th class="hist-th" style="min-width:80px">Total</th>
    <th class="hist-th" style="min-width:75px">Resultado</th>
  </tr></thead>`;
  const tbody=document.createElement('tbody');
  months.forEach(mi=>{
    const mk=String(mi);
    if(!hist[mk])hist[mk]={w0:'',w1:'',w2:'',w3:'',w4:'',target:''};
    const md=hist[mk];
    const ws=[md.w0||'',md.w1||'',md.w2||'',md.w3||'',md.w4||''];
    const sm=wSum(ws);const tgt=parseFloat(md.target||'')||0;
    const st=tgt>0?calcSt(sm,tgt,m.inverted):'na';const si2=stInfo(st);
    const tr=document.createElement('tr');tr.className='hist-tr';
    tr.innerHTML=`
      <td class="hist-td mlbl">${MNS[mi]}</td>
      <td class="hist-td"><input class="hist-inp" value="${esc(md.target)}" placeholder="Meta" onchange="setHD(${yr},'${mid}',${mi},'target',this.value)" oninput="setHD(${yr},'${mid}',${mi},'target',this.value)"></td>
      ${[0,1,2,3,4].map(wi=>`<td class="hist-td"><input class="hist-inp" value="${esc(ws[wi])}" placeholder="—" onchange="setHD(${yr},'${mid}',${mi},'w${wi}',this.value)" oninput="setHD(${yr},'${mid}',${mi},'w${wi}',this.value)"></td>`).join('')}
      <td class="hist-td res" style="color:var(--text)">${sm>0?sm.toLocaleString('pt-BR'):'—'}</td>
      <td class="hist-td res"><span class="badge ${si2.c}" style="font-size:9px"><span class="bd" style="background:${si2.d}"></span>${si2.l}</span></td>`;
    tbody.appendChild(tr);
  });
  tbl.appendChild(tbody);tw.appendChild(tbl);wrap.innerHTML='';wrap.appendChild(tw);
}

function setHD(yr,mid,mo,field,val){
  if(!S.hist[yr])S.hist[yr]={};
  if(!S.hist[yr][mid])S.hist[yr][mid]={};
  if(!S.hist[yr][mid][mo])S.hist[yr][mid][mo]={w0:'',w1:'',w2:'',w3:'',w4:'',target:''};
  S.hist[yr][mid][mo][field]=val;
  save();renderHist();
}

/* ── ACCORDION ── */
function toggleAcc(btn){btn.classList.toggle('open');const b=btn.nextElementSibling;if(b)b.classList.toggle('open')}

/* ── PAGE NAV ── */
const PT={dashboard:{t:'Visão Geral',s:'Panorama completo do negócio'},metrics:{t:'Métricas & Semanas',s:'Insira os dados semana a semana'},history:{t:'Histórico Mensal',s:'Evolução das métricas mês a mês'},notes:{t:'Ideias & Planos',s:'Documente ideias, planos e aprendizados'},goals:{t:'Metas do Trimestre',s:'Foco, iniciativas e decisões do trimestre'}};
function showPage(name,el){
  document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
  const pg=document.getElementById('page-'+name);if(pg)pg.classList.add('active');
  if(el)el.classList.add('active');
  const info=PT[name]||{t:'',s:''};setTxt('page-title',info.t);setTxt('page-sub',info.s);
  if(name==='dashboard')updateAll();
  if(name==='metrics')renderMetrics();
  if(name==='history'){refreshHistSel();renderHist();}
  if(name==='settings') {
    loadAISettings();
    loadFBSettings();
  }
}

async function loadAISettings() {
  try {
    const res = await fetch('../api/settings.php?action=get_ai');
    const data = await res.json();
    if (data) {
      const keyInp = document.getElementById('settings-openai-key');
      const promptInp = document.getElementById('settings-openai-prompt');
      if (keyInp) keyInp.value = data.openai_key || '';
      if (promptInp) promptInp.value = data.openai_prompt || '';
    }
  } catch (e) {}
}

async function testAIConnection() {
  const key = document.getElementById('settings-openai-key').value;
  const status = document.getElementById('ai-conn-status');
  status.textContent = 'Testando...';
  status.style.color = 'var(--text3)';
  
  const fd = new FormData();
  fd.append('openai_key', key);
  
  try {
    const res = await fetch('../api/settings.php?action=test_ai', {
      method: 'POST',
      body: fd
    });
    const data = await res.json();
    if (data.success) {
      status.textContent = 'Status: Conectado ✓';
      status.style.color = 'var(--green)';
    } else {
      status.textContent = 'Status: Chave inválida ✗';
      status.style.color = 'var(--red)';
    }
  } catch (e) {
    status.textContent = 'Status: Erro de conexão';
    status.style.color = 'var(--red)';
  }
}

async function saveAISettings() {
  const key = document.getElementById('settings-openai-key').value;
  const prompt = document.getElementById('settings-openai-prompt').value;
  
  const fd = new FormData();
  fd.append('openai_key', key);
  fd.append('openai_prompt', prompt);
  
  try {
    const res = await fetch('../api/settings.php?action=save_ai', {
      method: 'POST',
      body: fd
    });
    const data = await res.json();
    if (data.success) {
      saveToast();
    } else {
      alert(data.error || 'Erro ao salvar');
    }
  } catch (e) {
    alert('Erro de rede');
  }
}

async function loadFBSettings() {
  try {
    const res = await fetch('../api/facebook.php?action=get_fb');
    const data = await res.json();
    if (data) {
      const tokenInp = document.getElementById('settings-fb-token');
      const accountInp = document.getElementById('settings-fb-account');
      if (tokenInp) tokenInp.value = data.fb_access_token || '';
      if (accountInp) accountInp.value = data.fb_ad_account_id || '';
    }
  } catch (e) {}
}

async function saveFBSettings() {
  const token = document.getElementById('settings-fb-token').value;
  const account = document.getElementById('settings-fb-account').value;
  const status = document.getElementById('fb-status');
  
  status.textContent = 'Salvando e validando...';
  
  const fd = new FormData();
  fd.append('fb_access_token', token);
  fd.append('fb_ad_account_id', account);
  
  try {
    const res = await fetch('../api/facebook.php?action=save_fb', {
      method: 'POST',
      body: fd
    });
    const data = await res.json();
    if (data.success) {
      status.textContent = 'Status: ' + (data.warning || 'Conectado ✓');
      status.style.color = data.warning ? 'var(--yellow)' : 'var(--green)';
      saveToast();
    } else {
      status.textContent = 'Status: Erro na conexão ✗';
      status.style.color = 'var(--red)';
      alert(data.error || 'Erro ao salvar');
    }
  } catch (e) {
    status.textContent = 'Status: Erro de rede';
    status.style.color = 'var(--red)';
  }
}

/* ── IMPORT ── */
function openImport() {
  document.getElementById('modal-import').style.display = 'flex';
}
function closeImport() {
  document.getElementById('modal-import').style.display = 'none';
  document.getElementById('import-log').innerHTML = '';
}
function copyWebhook() {
  const inp = document.querySelector('#page-settings input[readonly]');
  if (inp) {
    inp.select();
    document.execCommand('copy');
    saveToast();
  }
}
async function uploadCSV() {
  const fileInp = document.getElementById('csv-file');
  const log = document.getElementById('import-log');
  
  if (!fileInp.files.length) {
    alert('Selecione um arquivo CSV.');
    return;
  }
  
  const fd = new FormData();
  fd.append('file', fileInp.files[0]);
  
  log.innerHTML = 'Processando...';
  
  try {
    const res = await fetch('../api/import.php', {
      method: 'POST',
      body: fd
    });
    const data = await res.json();
    if (data.success) {
      log.innerHTML = `Sucesso! ${data.imported} linhas importadas.<br>`;
      if (data.errors.length) {
        log.innerHTML += `<span style="color:var(--red)">Erros:<br>${data.errors.join('<br>')}</span>`;
      }
      setTimeout(() => {
        closeImport();
        updateAll();
      }, 2000);
    } else {
      log.innerHTML = `<span style="color:var(--red)">${data.error}</span>`;
    }
  } catch (e) {
    log.innerHTML = '<span style="color:var(--red)">Erro de conexão</span>';
  }
}

/* ── CRUD ── */
function addMetric(si){S.sections[si].metrics.push({id:uid(),name:'',target:'',weeks:['','','','',''],owner:'',inverted:false});rerender()}
function delMetric(si,mi){S.sections[si].metrics.splice(mi,1);rerender()}
function toggleInv(si,mi){S.sections[si].metrics[mi].inverted = !S.sections[si].metrics[mi].inverted; rerender()}
function addSection(){S.sections.push({id:uid(),label:'Nova Categoria',metrics:[{id:uid(),name:'',target:'',weeks:['','','','',''],owner:'',inverted:false}]});rerender();showPage('metrics',document.querySelector('#page-metrics~*')||null)}
function delSection(si){if(confirm('Remover esta categoria?')){S.sections.splice(si,1);rerender()}}
function rerender(){save();renderMetrics();updateAll()}
function fullRefresh(){renderMetrics();updateAll()}

/* ── PERSISTENCE ── */
function collectNotes(){['ideas','plans','learn','blocks','northstar','initiatives','decisions'].forEach(k=>{const e=document.getElementById('note-'+k);if(e)S.notes[k]=e.value})}
function loadNotes(){['ideas','plans','learn','blocks','northstar','initiatives','decisions'].forEach(k=>{const e=document.getElementById('note-'+k);if(e)e.value=S.notes[k]||''})}
function save(){
  collectNotes();
  S.month=document.getElementById('monthLabel')?.value||S.month;
  const pi=document.getElementById('inp-profit'),ri=document.getElementById('inp-revenue'),ai=document.getElementById('inp-ads');
  if(pi)S.ov.profit=pi.value;if(ri)S.ov.revenue=ri.value;if(ai)S.ov.ads=ai.value;
  try{sessionStorage.setItem(SK,JSON.stringify(S))}catch(e){}
}
function saveToast(){save();const t=document.getElementById('toast');t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2000)}
function load(){try{const s=sessionStorage.getItem(SK);if(s){const p=JSON.parse(s);if(p?.sections){S=p;if(!S.ov)S.ov={profit:'',revenue:'',ads:''};if(!S.wDates)S.wDates=['','','','',''];if(!S.roi)S.roi={price:'',target:''};if(!S.hist)S.hist={}}}}catch(e){}}
function clearAll(){if(!confirm('Limpar todos os dados?'))return;sessionStorage.removeItem(SK);location.reload()}

/* ── INIT ── */
load();
document.getElementById('monthLabel').value=S.month||'';
document.getElementById('hist-year').value=new Date().getFullYear();
loadNotes();
renderMetrics();
updateAll();
refreshHistSel();
setInterval(save,30000);
