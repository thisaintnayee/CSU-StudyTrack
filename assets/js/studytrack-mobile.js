// StudyTrack Mobile v6 — replace the contents of studytrack-mobile.js
// Load with defer. Uses the site's own sidebar, links and account controls.
(() => {
  function start(){
  const sidebar = document.querySelector('aside.sidebar');
  const topbar = document.querySelector('header.topbar');
  if (!sidebar || !topbar || document.getElementById('stm-dock')) return;
  const routes = [
    ['dashboard','Home','M3 10 12 3l9 7v10H15v-6H9v6H3Z'],
    ['subjects','Subjects','M12 6Q8 3 2 5v14q6-2 10 1 4-3 10-1V5Q16 3 12 6v14'],
    ['tasks','Tasks','m3 6 2 2 4-5m-6 11 2 2 4-5M12 6h9M12 14h9M3 21h18'],
    ['progress','Progress','M4 20v-7h3v7zM11 20V4h3v16zM18 20V9h3v11z'],
  ];
  const css = document.createElement('style');
  css.textContent = `
  #stm-dock{display:none}
  @media(max-width:768px){
    body.stm-live{--stm-gap:calc(92px + env(safe-area-inset-bottom,0px));margin:0!important;display:block!important;min-width:0!important;padding-bottom:var(--stm-gap)!important}
    body.stm-live:has(.manage-subjects-btn){--stm-gap:calc(146px + env(safe-area-inset-bottom,0px))}
    body.stm-live :is(.main-content,.main-wrapper,.workspace,main.content,header.topbar){margin-left:0!important;width:100%!important;min-width:0!important;box-sizing:border-box!important}
    body.stm-live header.topbar{display:flex!important;align-items:center!important;justify-content:space-between!important;padding:10px 16px!important;min-height:66px!important;height:auto!important;gap:8px!important}
    body.stm-live header.topbar h2{font-size:21px!important;line-height:1.2;margin:2px 0 0!important}
    body.stm-live header.topbar .eyebrow{font-size:10px!important;letter-spacing:1.4px!important}
    body.stm-live header.topbar .profile-button>span:nth-child(2){display:none!important}
    body.stm-live .topbar .profile-dropdown{max-width:calc(100vw - 32px)!important;right:0!important}
    body.stm-live main.content{padding:14px 16px 24px!important;overflow-wrap:anywhere}
    body.stm-live .manage-subjects-btn{bottom:calc(88px + env(safe-area-inset-bottom,0px))!important;right:16px!important;min-height:40px;box-sizing:border-box}
    #stm-dock{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));position:fixed;z-index:990;bottom:calc(10px + env(safe-area-inset-bottom,0px));left:50%;transform:translateX(-50%);width:min(460px,calc(100% - 20px));padding:5px;box-sizing:border-box;border:1px solid #ffffff50;background:linear-gradient(120deg,#245a48f7,#123c30fa);backdrop-filter:blur(16px);box-shadow:0 7px 25px #15392d35;border-radius:21px}
    #stm-dock>*{appearance:none;color:#f0fbf6;background:transparent;border:none;box-shadow:none;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-width:0;margin:0;padding:0;border-radius:16px;min-height:54px;font:600 clamp(10px,2.9vw,12px)/1.15 "Segoe UI",system-ui,sans-serif;letter-spacing:0;text-decoration:none;cursor:pointer;touch-action:manipulation}
    #stm-dock svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
    #stm-dock [aria-current]{background:#d6f2e4;color:#123f30}
    #stm-dock>*:focus-visible{outline:2px solid #ffcd63;outline-offset:-3px}
    body.stm-live aside.sidebar{display:none!important}
    #stm-week{display:flex;justify-content:space-between;align-items:center;gap:10px;border-radius:10px;padding:9px 12px;margin:6px 4px;background:#e1f2e8;color:#174d38;font:600 13px/1.35 system-ui,sans-serif}
    #stm-week b{font-weight:750}
    body.stm-live .topbar .profile-dropdown{max-height:calc(100dvh - 172px)!important;overflow-y:auto}
  }
  @media screen and (max-width:768px){
    body.stm-live{background:linear-gradient(145deg,#e5f5ee,#faf9ee 57%,#fff4d7)!important;min-height:100dvh;box-sizing:border-box}
    body.stm-live .workspace{padding:0!important;max-width:100%!important}
    body.stm-live header.topbar{background:#f9fffae8!important;border-bottom:1px solid #18493114;position:relative;z-index:100}
    body.stm-live header.topbar .profile-button{min-height:44px;padding:4px 8px!important}
    body.stm-live main.content{padding:12px 14px 24px!important}
    body.stm-live main.content :is(.card,.task-card,.subject-card,.progress-card,.stat-card){
      min-width:0!important;width:100%!important;box-sizing:border-box!important;
      border-radius:17px!important;padding:15px!important;box-shadow:0 3px 14px #143b2d09!important}
    body.stm-live main.content .heading{display:flex!important;align-items:center!important;justify-content:space-between!important;flex-wrap:wrap;gap:8px!important;margin:4px 0 12px!important}
    body.stm-live main.content .heading h1{font-size:20px!important;line-height:1.25!important;margin:0!important}
    body.stm-live main.content .heading .btn{font-size:13px!important;padding:10px 12px!important;min-height:44px;box-sizing:border-box;border-radius:13px!important;width:auto!important}
    body.stm-live main.content :is(.hero,.welcome-card,.dashboard-hero,.hero-card,.welcome-banner){
      background:radial-gradient(circle at 96% 0%,#6b9c70,#28624b 38%,#124536)!important;
      color:white!important;padding:20px!important;min-height:0!important;border-radius:20px!important}
    body.stm-live main.content :is(.hero,.welcome-card,.dashboard-hero,.hero-card,.welcome-banner) :is(h1,h2){font-size:clamp(20px,5.6vw,26px)!important;color:white!important;margin:8px 0!important}
    #stm-summary{display:flex;gap:14px;align-items:center;padding:12px 16px;margin:12px 0;background:#fffefa;color:#184d3c;text-decoration:none;border-radius:18px;box-shadow:0 3px 16px #164d330a;font:600 14px system-ui}
    #stm-summary b{display:grid;place-items:center;width:56px;height:56px;background:radial-gradient(closest-side,#fffefa 81%,transparent 84%),conic-gradient(#23825e var(--done),#e2efe8 0);border-radius:50%;font-size:13px}
    #stm-summary span{margin-left:auto;font-size:12px}
    body.stm-live .subjects-heading .heading-text :is(p,.eyebrow),body.stm-live .subject-card .subject-badge{display:none!important}
    body.stm-live .subjects-heading .heading-text{flex:0 1 auto!important;width:auto!important}
    body.stm-live .subject-summary{margin:0 0 12px!important;font-size:13px!important}
    body.stm-live main.content :is(.subject-grid,.subjects-grid){display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}
    body.stm-live main.content .subject-empty{grid-column:1/-1}
    body.stm-live main.content .card.subject-card{display:flex!important;flex-direction:column;min-height:0!important;height:auto!important;padding:12px!important;gap:8px!important;background:#ffffffeb!important;color:#193f32}
    body.stm-live .subject-card :is(.subject-card-header,.subject-divider,.subject-actions,.subject-task-count){margin:0!important}
    body.stm-live .subject-card .icon-box{width:34px!important;height:34px!important;font-size:15px!important;border-radius:11px!important}
    body.stm-live .subject-card :is(h2,h3){font-size:16px!important;margin:0!important;line-height:1.3;white-space:normal!important}
    body.stm-live .subject-card .subject-task-count{font-size:12px!important;gap:4px!important}
    body.stm-live .subject-card .subject-actions{margin-top:auto!important}
    body.stm-live .subject-card .subject-actions a{display:flex;align-items:center;justify-content:space-between;min-height:44px;padding:4px!important;font-size:12px!important;box-sizing:border-box}
    body.stm-live :is(.manage-subjects-btn,a[href$="manage_study.php"]){position:fixed!important;bottom:calc(88px + env(safe-area-inset-bottom,0px))!important;right:14px!important;z-index:980;display:inline-flex;align-items:center;gap:6px!important;padding:8px 13px!important;font-size:13px!important;background:#fffefa!important;color:#164936!important;border-radius:14px!important;box-shadow:0 3px 14px #13392b20!important;min-height:44px!important;box-sizing:border-box;text-decoration:none}
    body.stm-live #stm-manage-row{display:flex;justify-content:flex-end;margin:12px 0 0;grid-column:1/-1}
    body.stm-live #stm-manage-row > *{position:static!important;transform:none!important;width:auto!important;margin:0!important;z-index:auto!important}
    body.stm-live:has(#stm-manage-row){--stm-gap:calc(92px + env(safe-area-inset-bottom,0px))}
    body.stm-live main.content :is(.subject-grid,.subjects-grid)>.subject-card{grid-column:auto!important;max-width:100%!important;margin:0!important}
    body.stm-live main.content .subject-card .subject-actions a{width:100%!important;min-width:0!important;white-space:normal!important}
    body.stm-live main.content .subject-card .subject-task-count{white-space:normal!important}
    body.stm-live main.content .subject-card .subject-divider{height:1px!important}
    body.stm-live main.content .subject-card .subject-card-header{min-height:0!important}
    body.stm-live main.content .subject-card .subject-badge{display:none!important}
    body.stm-live main.content :is(.task-grid,.tasks-grid,.progress-grid,.dashboard-grid,.account-container,.profile-grid){grid-template-columns:minmax(0,1fr)!important;gap:12px!important;min-width:0!important}
    body.stm-live main.content :is(.task-card,.task-item,.account-detail){min-height:0!important;height:auto!important;padding:12px!important;gap:8px!important}
    body.stm-live main.content :is(.task-card,.task-item) :is(h2,h3,.task-title){font-size:16px!important;margin:3px 0!important}
    body.stm-live main.content :is(.task-actions,.task-filters,.account-actions){display:flex;flex-wrap:wrap;gap:8px!important}
    body.stm-live main.content :is(.task-actions,.task-filters) :is(button,a){min-height:42px;font-size:13px!important}
    body.stm-live main.content :is(.progress-card,.account-card,.account-information,.chart-container,.detail-text){max-width:100%;min-width:0;overflow-wrap:anywhere}
    body.stm-live main.content canvas{max-width:100%!important}
    body.stm-live main.content :is(input:not([type=checkbox],[type=radio]),select,textarea){max-width:100%;box-sizing:border-box;font-size:16px!important}
  }
  @media screen and (max-width:768px){
    body.stm-live main.content .stm5-hide{display:none!important}
    body.stm-live main.content{padding-bottom:calc(104px + env(safe-area-inset-bottom,0px))!important}
    body.stm-live main.content.stm5-home :is(.hero,.welcome-card,.dashboard-hero,.hero-card,.welcome-banner){padding:16px!important;gap:6px!important;margin-bottom:10px!important}
    body.stm-live .stm5-home :is(.hero,.welcome-card,.dashboard-hero,.hero-card,.welcome-banner) :is(p,.btn,h1,h2){margin:4px 0!important}
    body.stm-live .stm5-home :is(.hero,.welcome-card,.dashboard-hero,.hero-card,.welcome-banner) .btn{padding:8px 13px!important;min-height:44px!important;font-size:13px!important;box-sizing:border-box}
    .stm5-week{display:flex;align-items:center;gap:14px;text-decoration:none;background:#fffefa;color:#174936;padding:14px;border-radius:18px;font:700 15px system-ui}
    .stm5-week b{display:grid;place-items:center;background:radial-gradient(closest-side,#fffefa 81%,transparent 84%),conic-gradient(#237b54 var(--pct),#e0efe7 0);width:60px;height:60px;border-radius:50%;font-size:14px}
    .stm5-week small{display:block;font:500 12px system-ui;margin-top:5px}
    .stm5-week span{margin-left:auto;font-size:20px}
    body.stm-live main.content .stm5-empty{min-height:0!important;padding:14px 6px!important;gap:6px!important}
    body.stm-live main.content .stm5-stats{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:7px!important;margin-bottom:12px!important}
    body.stm-live main.content .stm5-stats>*{display:flex!important;flex-direction:column!important;text-align:center;align-items:center!important;justify-content:flex-start!important;gap:6px!important;min-width:0!important;min-height:0!important;padding:12px 4px!important;margin:0!important;grid-column:auto!important}
    body.stm-live .stm5-stats :is(.icon-box,.stat-icon){width:30px!important;height:30px!important;font-size:14px!important}
    body.stm-live .stm5-stats :is(h2,h3,strong,.stat-value){font-size:21px!important;margin:0!important}
    body.stm-live .stm5-stats .stm5-label{display:block;font-size:12px!important;line-height:1.25!important;margin:4px 0!important;white-space:normal!important}
    body.stm-live main.content:is(.stm5-progress,.stm5-tasks) .heading-text :is(p,.eyebrow){display:none!important}
    body.stm-live main.content .stm5-task{padding:13px!important;gap:6px!important;min-height:0!important;height:auto!important;margin:0!important;justify-content:flex-start!important}
    body.stm-live main.content .stm5-task>:is(div,header,footer,section,p,h2,h3,hr){margin-block:3px!important;padding-block:2px!important;min-height:0!important;gap:6px!important}
    body.stm-live .stm5-task :is(.icon-box,.task-icon){width:28px!important;height:28px!important;font-size:13px!important}
    body.stm-live .stm5-task .stm5-date{font-size:12px!important;margin:0!important}
    .stm5-filters{display:flex;gap:3px;padding:4px;background:#ffffffde;border-radius:15px;margin:12px 0}
    .stm5-filters button{flex:1 1 auto;min-height:44px;font:600 12px system-ui;background:transparent;color:#214835;border:none;border-radius:12px;padding:4px}
    .stm5-filters button[aria-pressed=true]{background:#18503c;color:white}
    .stm5-note{padding:20px;border-radius:16px;background:#ffffffce;color:#214835;line-height:1.5}
  }
  @media screen and (max-width:768px){
    body.stm-live main.content.stm6-list .heading.stm6-heading{display:grid!important;grid-template-columns:minmax(0,1fr) auto!important;gap:8px!important;align-items:center!important;margin:6px 0 16px!important}
    body.stm-live .stm6-heading .heading-text{min-width:0!important;width:auto!important}
    body.stm-live .stm6-heading .heading-text .subject-summary{display:block!important;background:none!important;box-shadow:none!important;border:none!important;padding:0!important;margin:3px 0 0!important;font-size:12px!important}
    body.stm-live .stm6-heading .subject-summary i{display:none!important}
    body.stm-live main.content .stm6-heading .btn{display:inline-flex!important;align-items:center!important;justify-content:center!important;justify-self:end;margin:0!important;gap:6px!important;padding:0 12px!important;width:auto!important;min-height:44px!important;border-radius:13px!important;background:#18503c!important;color:white!important;box-shadow:none!important;white-space:nowrap;font:600 13px system-ui!important}
    body.stm-live main.content.stm6-list .subject-card .subject-actions{margin-top:auto!important;width:100%!important}
    body.stm-live main.content.stm6-list .subject-card .subject-actions a{display:flex!important;align-items:center!important;justify-content:space-between!important;margin:0!important}
    body.stm-live main.content.stm6-list .stm5-filters{display:grid;grid-template-columns:1.1fr 1.35fr .85fr;gap:2px;margin:0 0 14px}
    body.stm-live .stm5-filters button{white-space:nowrap;min-width:0;padding:0;font-size:clamp(11px,3vw,13px)}
    body.stm-live .stm5-task :is(.task-footer,.task-actions,.card-footer){display:flex!important;align-items:center!important;justify-content:space-between!important}
    body.stm-live .stm5-task :is(.task-footer,.task-actions,.card-footer) .btn{margin-inline-start:auto!important;min-height:44px!important;display:inline-flex!important;align-items:center!important}
    body.stm-live main.content.stm5-progress{font-variant-numeric:tabular-nums}
    body.stm-live main.content.stm5-progress .stm5-hide{display:none!important}
    .stm6-summary{display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:clamp(9px,3vw,16px);background:#fffefa;border-radius:18px;margin:0 0 14px;padding:16px;color:#456455;font:500 13px system-ui;font-variant-numeric:tabular-nums}
    .stm6-summary b{width:62px;height:62px;display:grid;place-items:center;background:radial-gradient(closest-side,#fffefa 81%,transparent 84%),conic-gradient(#23825e var(--amount),#e2efe8 0);border-radius:50%;color:#143f31}
    .stm6-summary strong{display:block;font-size:18px;margin-top:3px;color:#143f31}
    .stm6-summary div:last-child{text-align:right}
    body.stm-live main.content.stm5-progress .stm6-rows{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:0!important;background:#fffefa;border-radius:18px;padding:0 14px!important;min-width:0}
    body.stm-live main.content.stm5-progress .stm6-rows>.stm6-row{display:grid!important;grid-template-columns:minmax(0,1fr) auto!important;align-items:center!important;gap:6px 12px!important;background:none!important;border:0!important;border-bottom:1px solid #dfece5!important;border-radius:0!important;box-shadow:none!important;padding:12px 0!important;margin:0!important;min-height:0!important;height:auto!important}
    body.stm-live main.content .stm6-row>.icon-box{display:none!important}
    body.stm-live main.content .stm6-row .stm6-name{grid-area:1/1;margin:0!important;font-size:14px!important;overflow-wrap:anywhere}
    body.stm-live main.content .stm6-row .stm6-count{grid-area:1/2;text-align:right;justify-self:end;font-size:12px!important;margin:0!important;max-width:135px}
    body.stm-live main.content .stm6-row .stm6-bar{grid-area:2/1/3/-1;width:100%!important;height:6px!important;margin:0!important;border-radius:12px;overflow:hidden;background:#dfede7}
    body.stm-live main.content .stm6-row .stm6-bar>span{display:block;height:100%;background:#27865e}
    body.stm-live main.content .stm6-row .stm6-pct{grid-area:3/1;font-size:14px!important;margin:0!important}
    body.stm-live main.content .stm6-row .stm6-link{grid-area:3/2;justify-self:end;display:inline-flex!important;align-items:center!important;justify-content:flex-end!important;width:auto!important;min-height:44px!important;font-size:13px!important;padding:0 4px!important;margin:0!important}
    .stm6-scroll{overflow-x:auto;max-width:100%;min-width:0;background:#fffefa;border-radius:16px}
    .stm6-scroll table{width:100%;border-collapse:collapse;font-size:13px;font-variant-numeric:tabular-nums}
    .stm6-scroll :is(th,td){text-align:right;padding:12px 9px;border-bottom:1px solid #e3eee7;vertical-align:middle;white-space:nowrap}
    .stm6-scroll :is(th,td):first-child{text-align:left;white-space:normal;min-width:88px}
    .stm6-scroll th{color:#174936;background:#e7f4ec}
    @media(max-width:359px){body.stm-live main.content.stm6-list .heading h1{font-size:16px!important}body.stm-live main.content .stm6-heading .btn{font-size:12px!important;padding:0 8px!important}}
  }
`;
  const dock=document.createElement('nav');
  dock.id='stm-dock';
  dock.dataset.version='6';
  dock.setAttribute('aria-label','StudyTrack');
  for(const [route,title,path] of routes){
    const item=document.createElement('a');
    item.innerHTML='<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'+path+'"/></svg>';
    item.append(document.createTextNode(title));
    const existing=[...sidebar.querySelectorAll('a[href]')].find(a=>a.pathname.endsWith('/'+route+'.php') && a.origin===location.origin);
    item.href=existing?existing.href:route+'.php';
    if(location.pathname.endsWith('/'+route+'.php')) item.setAttribute('aria-current','page');
    dock.append(item);
  }
  const menu=topbar.querySelector('.profile-dropdown');
  const logout=menu?.querySelector('a[href*="logout.php"]');
  const week=document.createElement('div');
  week.id='stm-week';
  const summary=document.createElement('a');
  summary.id='stm-summary';
  summary.href=dock.children[3].href;
  const mq=matchMedia('(max-width:768px)');
  const manageRow=document.createElement('div');
  manageRow.id='stm-manage-row';
  const originalPlace=document.createComment('StudyTrack mobile');
  // Scope every enhancement to the current mobile layout. Keep original actions.
  const undo=[];
  function mark(el,name){
    if(!el||el.classList.contains(name))return;
    const hadClass=el.hasAttribute('class');
    el.classList.add(name);
    undo.push(()=>{el.classList.remove(name);if(!hadClass && !el.className)el.removeAttribute('class');});
  }
  function insertBefore(el,node){
    el.before(node);
    undo.push(()=>node.remove());
  }
  function enhance(main){
    if(!main)return;
    const page=location.pathname.split('/').pop();
    const clean=e=>e.textContent.replace(/\s+/g,' ').trim();
    const leaves=(root,re)=>Array.from(root.querySelectorAll('span,p,div,small,strong,b,h1,h2,h3,h4,label,a,button,em')).filter(e=>re.test(clean(e)) && !Array.from(e.children).some(c=>re.test(clean(c))));
    function parent(el,test){
      for(let p=el?.parentElement;p&&p!==main;p=p.parentElement)if(test(p))return p;
    }
    if(page==='subjects.php'||page==='tasks.php'){
      mark(main,'stm6-list');
      const heading=main.querySelector('.heading');
      if(heading && heading.querySelector('.btn,a[href*="#add"]')){
        mark(heading,'stm6-heading');
        const summary=main.querySelector('.subject-summary');
        const title=heading.querySelector('.heading-text');
        if(page==='subjects.php' && summary && title && !title.contains(summary)){
          const spot=document.createComment('subject count');
          summary.before(spot);title.append(summary);
          undo.push(()=>spot.replaceWith(summary));
        }
      }
    }
    if(page==='progress.php'){
      const active='a,button,input,select,textarea,[role=button],[onclick]';
      const fields=['Completed tasks','Pending tasks','Overall progress'].map(t=>leaves(main,new RegExp('^'+t+'$','i'))[0]);
      if(fields.every(Boolean)){
        const group=parent(fields[0],p=>fields.every(l=>p.contains(l)));
        if(group && group.children.length===3 && !group.querySelector(active)){
          const values=fields.map(l=>{
            const cell=Array.from(group.children).find(c=>c.contains(l));
            return clean(cell).replace(clean(l),'').trim();
          });
          if(/^\d+$/.test(values[0]) && /^\d+$/.test(values[1]) && /^\d+(\.\d+)?\s*%$/.test(values[2]) && parseFloat(values[2])<=100){
            const panel=document.createElement('section');
            panel.className='stm6-summary';panel.setAttribute('aria-label','Overall progress');
            panel.innerHTML='<b></b><div>Completed<strong></strong></div><div>Pending<strong></strong></div>';
            panel.firstChild.textContent=values[2];
            panel.style.setProperty('--amount',parseFloat(values[2])+'%');
            panel.querySelector('strong').textContent=values[0]+' of '+(Number(values[0])+Number(values[1]));
            panel.querySelectorAll('strong')[1].textContent=values[1];
            insertBefore(group,panel);mark(group,'stm5-hide');
          }
        }
      }
      const cards=main.querySelectorAll('.subject-progress-card,.subject-grid .subject-card,.progress-subject-card,.subject-progress-item');
      for(const card of cards){
        const title=card.querySelector('h2,h3,h4,.subject-name');
        const count=leaves(card,/^\d+\s*(of|\/)\s*\d+(\s+tasks?)?(\s+completed)?$/i)[0];
        const pct=leaves(card,/^\d+(\.\d+)?\s*%$/)[0];
        const bar=card.querySelector('.bar,.progress-bar,.progress-track,progress');
        if(!title||(!count&&!pct)||!bar)continue;
        mark(card.parentElement,'stm6-rows');mark(card,'stm6-row');
        mark(title,'stm6-name');mark(count,'stm6-count');mark(pct,'stm6-pct');mark(bar,'stm6-bar');
        const link=card.querySelector('a[href*="tasks.php"],a.btn,button');
        if(link)mark(link,'stm6-link');
      }
      for(const table of main.querySelectorAll('table')){
        const wrap=document.createElement('div');
        wrap.className='stm6-scroll';wrap.tabIndex=0;wrap.setAttribute('role','region');wrap.setAttribute('aria-label','Progress details');
        table.before(wrap);wrap.append(table);
        undo.push(()=>wrap.replaceWith(table));
      }
    }
    if(page==='progress.php'){
      mark(main,'stm5-progress');
      const labels=['Completed tasks','Pending tasks','Overall progress'].map(t=>leaves(main,new RegExp('^'+t+'$','i'))[0]);
      if(labels.every(Boolean)){
        const group=parent(labels[0],p=>labels.every(l=>p.contains(l)));
        if(group && group.children.length===3){
          const cards=Array.from(group.children);
          if(cards.every(c=>labels.filter(l=>c.contains(l)).length===1)){
            mark(group,'stm5-stats');
            labels.forEach(l=>mark(l,'stm5-label'));
          }
        }
      }
    }
    if(page==='dashboard.php'){
      mark(main,'stm5-home');
      const title=leaves(main,/^this week$/i)[0];
      const weekCard=parent(title,p=>/%/.test(clean(p))&&/completed/i.test(clean(p))&&/pending/i.test(clean(p)));
      if(weekCard && !weekCard.querySelector('a,button,input,select,textarea,[onclick],[role=button]')){
        const t=clean(weekCard);
        const pct=leaves(weekCard,/^\d{1,3}(?:\.\d+)?\s*%$/)[0];
        const done=t.match(/(\d+)\s*completed/i), pending=t.match(/(\d+)\s*pending/i);
        if(pct && done && pending){
          const n=parseFloat(clean(pct));
          if(n<=100){
            const row=document.createElement('a');
            row.className='stm5-week';row.href=dock.children[3].href;
            row.innerHTML='<b></b><div>This week<small></small></div><span aria-hidden="true">→</span>';
            row.querySelector('b').textContent=n+'%';
            row.style.setProperty('--pct',n+'%');
            row.querySelector('small').textContent=done[1]+' completed · '+pending[1]+' pending';
            insertBefore(weekCard,row);mark(weekCard,'stm5-hide');
          }
        }
      }
      const empty=leaves(main,/^no upcoming tasks$/i)[0];
      if(empty)mark(empty.closest('.empty-state,.empty-box,.empty-tasks')||empty.parentElement,'stm5-empty');
    }
    if(page!=='tasks.php')return;
    mark(main,'stm5-tasks');
    const cards=new Set(main.querySelectorAll('.task-card'));
    for(const link of leaves(main,/^view task$/i)){
      const box=link.closest('.task-card,.card,article')||parent(link,p=>/deadline/i.test(clean(p))&&/scheduled/i.test(clean(p)));
      if(box && leaves(box,/^view task$/i).length===1)cards.add(box);
    }
    const items=Array.from(cards).filter(c=>!c.querySelector('.task-card')&&!c.closest('dialog,.modal,[hidden]'));
    if(!items.length)return;
    for(const c of items){
      mark(c,'stm5-task');
      for(const label of leaves(c,/^(scheduled|deadline)$/i))mark(label,'stm5-date');
    }
    const list=items[0].parentElement;
    if(!items.every(c=>c.parentElement===list)||list.matches('form'))return;
    const done=c=>/^(completed|done)$/i.test(c.dataset.status||'')||
      leaves(c,/^completed$/i).some(e=>!e.closest('button,a,form,select,h1,h2,h3,h4,dialog,.modal,[hidden]'));
    const filters=document.createElement('div');
    filters.className='stm5-filters';filters.setAttribute('role','group');filters.setAttribute('aria-label','Show tasks');
    const empty=document.createElement('p');empty.className='stm5-note';empty.setAttribute('role','status');
    const buttons=['Pending','Completed','All'].map((s,i)=>{
      const b=document.createElement('button');b.type='button';b.onclick=()=>show(i);filters.append(b);return b;
    });
    const heading=main.querySelector('.heading h1,h1');
    if(heading && !heading.children.length && /^upcoming tasks$/i.test(clean(heading))){
      const old=heading.textContent;heading.textContent='Study tasks';undo.push(()=>heading.textContent=old);
    }
    const anchor=list===main?items[0]:list;
    insertBefore(anchor,filters);insertBefore(anchor,empty);
    function show(i){
      const flags=items.map(done);
      const count=flags.filter(Boolean).length;
      const sizes=[items.length-count,count,items.length];
      buttons.forEach((b,j)=>{
        b.textContent=['Pending','Completed','All'][j]+' ('+sizes[j]+')';
        b.setAttribute('aria-pressed',String(i===j));
      });
      items.forEach((c,j)=>c.classList.toggle('stm5-hide',i!==2 && Number(flags[j])!==i));
      empty.hidden=!!sizes[i];
      empty.textContent=sizes[i]?'':i===0?'All caught up! See Completed to review your work.':'No completed tasks yet.';
    }
    undo.push(()=>items.forEach(c=>c.classList.remove('stm5-hide')));
    show(0);
  }
  function update(){
    if(mq.matches && !dock.isConnected){
      document.head.append(css);
      document.body.append(dock);
      if(getComputedStyle(dock).display!=='grid'){dock.remove();css.remove();return;}
      const source=sidebar.querySelector('.weekly-goal') || sidebar;
      const match=source.textContent.match(/(?:^|[^0-9.])(100|[0-9]{1,2})(?:[.][0-9]+)?\s*%/);
      const main=document.querySelector('main.content');
      const grid=main?.querySelector('.subject-grid,.subjects-grid');
      const manage=document.querySelector('.manage-subjects-btn,a[href$="manage_study.php"]');
      if(grid && manage && !manage.contains(grid)){
        manage.before(originalPlace);
        manageRow.append(manage);
        grid.after(manageRow);
      }
      if(match && main && !/this\s+week/i.test(main.textContent) && location.pathname.endsWith('/dashboard.php') &&
         !main.querySelector('.weekly-goal,.weekly-progress,.weekly-summary,#stm-summary')){
        const value=match[0].replace(/^[^0-9]/,'').trim();
        summary.innerHTML='<b></b>Weekly goal<span>Progress →</span>';
        summary.firstChild.textContent=value;
        summary.style.setProperty('--done',value.replace(/\s/g,''));
        const hero=main.querySelector(':scope > :is(.hero,.welcome-card,.dashboard-hero,.hero-card,.welcome-banner)');
        if(hero)hero.after(summary);else main.prepend(summary);
      }
      if(menu && match){
        const percent=document.createElement('b');
        percent.textContent=match[0].replace(/^[^0-9]/,'').trim();
        week.replaceChildren('Weekly goal',percent);
        if(logout)logout.before(week);else menu.append(week);
      }
      document.body.classList.add('stm-live');
      enhance(main);
    }else if(!mq.matches && dock.isConnected){
      while(undo.length)undo.pop()();
      document.body.classList.remove('stm-live');
      if(originalPlace.isConnected && manageRow.firstChild)originalPlace.replaceWith(manageRow.firstChild);
      manageRow.remove();
      dock.remove();summary.remove();week.remove();css.remove();
    }
  }
  mq.addEventListener('change',update);update();
  }
  if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",start,{once:true});else start();
})();