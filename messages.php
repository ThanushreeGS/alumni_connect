<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';
require_login();
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'student';
$back = $role === 'admin' ? 'admin_dashboard.php' : ($role === 'alumni' ? 'alumni_dashboard.php' : 'student_dashboard.php');
$me   = db_row($conn, 'SELECT full_name FROM users WHERE user_id=?', 'i', [$uid]);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Messages | Alumni Connect</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#fff;--panel:#fff;--line:#dbdbdb;--soft:#efefef;--text:#262626;--muted:#737373;--accent:#0095f6;--mine1:#7c3aed;--mine2:#3797f0;--theirs:#efefef;--danger:#ed4956;--hover:#fafafa}
@media (prefers-color-scheme:dark){:root{--bg:#000;--panel:#000;--line:#262626;--soft:#1a1a1a;--text:#f5f5f5;--muted:#a8a8a8;--theirs:#262626;--hover:#121212}}
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
html,body{height:100%;margin:0}
body{font-family:Inter,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--text)}
button{font-family:inherit}
svg.i{width:24px;height:24px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}

.ig{display:grid;grid-template-columns:397px 1fr;height:100dvh;max-width:1100px;margin:0 auto;border-left:1px solid var(--line);border-right:1px solid var(--line)}

/* ---- left: inbox ---- */
.inbox{border-right:1px solid var(--line);display:flex;flex-direction:column;min-height:0;background:var(--panel)}
.inbox-top{display:flex;align-items:center;gap:10px;padding:24px 20px 6px}
.inbox-top a.back{color:var(--text);text-decoration:none;display:grid;place-items:center;padding:4px;margin-left:-4px;border-radius:50%}
.inbox-top h1{font-size:20px;margin:0;font-weight:700;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.search{margin:12px 20px 8px;position:relative}
.search svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;stroke:var(--muted);fill:none;stroke-width:2;stroke-linecap:round}
.search input{width:100%;border:0;background:var(--soft);color:var(--text);padding:10px 14px 10px 36px;border-radius:10px;font:inherit;font-size:14px;outline:none}
.search input::placeholder{color:var(--muted)}
.inbox-label{display:flex;justify-content:space-between;align-items:center;padding:14px 20px 8px;font-weight:700;font-size:16px}
.convos{overflow-y:auto;flex:1;padding-bottom:8px}
.convo{display:flex;gap:12px;align-items:center;width:100%;padding:8px 20px;border:0;background:none;color:inherit;text-align:left;cursor:pointer;font:inherit}
.convo:hover{background:var(--hover)}
.convo.sel{background:var(--soft)}
.avatar{flex:none;border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:700;user-select:none}
/* story-style ring on inbox avatars */
.ring-wrap{flex:none;width:62px;height:62px;border-radius:50%;padding:2px;display:grid;place-items:center;background:linear-gradient(45deg,#f09433,#e6683c 25%,#dc2743 50%,#cc2366 75%,#bc1888)}
.convo:not(.unread) .ring-wrap{background:var(--line)}
.ring-wrap .in{width:100%;height:100%;border-radius:50%;background:var(--panel);padding:2px;display:grid;place-items:center}
.ring-wrap .avatar{width:100%;height:100%;font-size:21px}
.cmeta{min-width:0;flex:1}
.cname{font-size:14px;font-weight:400;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.csub{font-size:14px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px}
.convo.unread .cname{font-weight:600}
.convo.unread .csub{font-weight:600;color:var(--text)}
.dot{flex:none;width:8px;height:8px;border-radius:50%;background:var(--accent)}
.none{padding:36px 24px;color:var(--muted);font-size:14px;text-align:center;line-height:1.5}

/* ---- right: chat ---- */
.chat{display:flex;flex-direction:column;min-height:0;min-width:0;background:var(--panel);position:relative}
.chat-head{display:flex;align-items:center;gap:12px;padding:14px 20px;border-bottom:1px solid var(--line)}
.chat-head .avatar{width:44px;height:44px;font-size:17px}
.chat-head .who{flex:1;min-width:0;font-weight:600;font-size:16px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.chat-head .who small{display:block;font-weight:400;color:var(--muted);font-size:12px;margin-top:1px}
.ibtn{border:0;background:none;color:var(--text);cursor:pointer;padding:8px;border-radius:50%;display:grid;place-items:center;text-decoration:none}
.ibtn:hover{background:var(--soft)}
.mback{display:none}
.msgs{flex:1;overflow-y:auto;padding:16px 20px 8px;display:flex;flex-direction:column;gap:2px}
.day{align-self:center;color:var(--muted);font-size:12px;font-weight:500;margin:18px 0 10px}

/* profile intro at top of conversation */
.intro{display:flex;flex-direction:column;align-items:center;text-align:center;padding:28px 0 18px}
.intro .avatar{width:96px;height:96px;font-size:38px;margin-bottom:10px}
.intro b{font-size:20px;font-weight:600}
.intro span{color:var(--muted);font-size:14px;margin-top:2px}

.row{display:flex;gap:8px;align-items:flex-end;margin-top:8px}
.row.cont{margin-top:2px}
.row.me{justify-content:flex-end}
.row .avatar{width:28px;height:28px;font-size:11px}
.row .gap{width:28px;flex:none}
.col{display:flex;flex-direction:column;max-width:min(65%,460px);min-width:0}.me .col{align-items:flex-end}.them .col{align-items:flex-start}.edited{font-size:11px;color:var(--muted);margin:2px 6px 0}
.more{border:0;background:none;color:var(--muted);cursor:pointer;padding:4px;border-radius:50%;opacity:0;align-self:center;display:grid;place-items:center}.row:hover .more,.more:focus{opacity:1}.more:hover{background:var(--soft)}.more svg{width:20px;height:20px}
@media(hover:none){.more{opacity:.6}}
#msgMenu{position:fixed;z-index:60;background:var(--panel);border:1px solid var(--line);border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,.2);overflow:hidden;min-width:140px}#msgMenu[hidden]{display:none}#msgMenu button{display:block;width:100%;text-align:left;border:0;background:none;color:var(--text);padding:12px 16px;font:inherit;font-size:14px;cursor:pointer}#msgMenu button:hover{background:var(--soft)}#msgMenu .del{color:var(--danger);font-weight:600}
.editbar{display:flex;align-items:center;justify-content:space-between;margin:0 20px;padding:4px 8px 4px 16px;background:var(--soft);border-radius:14px;font-size:13px;color:var(--muted)}.editbar[hidden]{display:none}
.bub{max-width:100%;padding:10px 14px;border-radius:22px;font-size:14px;line-height:1.4;word-wrap:break-word;overflow-wrap:anywhere;white-space:pre-wrap}
/* grouped corners like Instagram */
.them .bub{background:var(--theirs)}
.them .bub.c{border-top-left-radius:4px}
.them .bub.n{border-bottom-left-radius:4px}
.me .bub{background:var(--mine1);background:linear-gradient(135deg,var(--mine1),var(--mine2));background-attachment:fixed;color:#fff}
.me .bub.c{border-top-right-radius:4px}
.me .bub.n{border-bottom-right-radius:4px}
.bub.big{background:none!important;font-size:44px;line-height:1.15;padding:0}
.stamp{align-self:center;font-size:11px;color:var(--muted);opacity:0;transition:opacity .15s;white-space:nowrap}
.row:hover .stamp{opacity:1}
.seen{align-self:flex-end;font-size:12px;color:var(--muted);margin:4px 4px 0}
.empty-chat{margin:auto;text-align:center;color:var(--muted);padding:20px}
.empty-chat .ring{width:96px;height:96px;border:2px solid var(--text);border-radius:50%;display:grid;place-items:center;margin:0 auto 14px;color:var(--text)}
.empty-chat .ring svg{width:46px;height:46px;stroke:currentColor;fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
.empty-chat h2{margin:0 0 4px;color:var(--text);font-size:20px;font-weight:500}
.empty-chat p{margin:0;font-size:14px}

/* ---- composer ---- */
.composer{display:flex;align-items:center;gap:4px;margin:8px 20px 20px;border:1px solid var(--line);border-radius:26px;padding:4px 8px 4px 6px;min-height:46px}
.composer textarea{flex:1;border:0;outline:none;resize:none;background:none;color:var(--text);font:inherit;font-size:14px;max-height:110px;padding:10px 4px;line-height:1.3;overflow-y:auto}
.composer textarea::placeholder{color:var(--muted)}
.composer .send{border:0;background:none;color:var(--accent);font:inherit;font-weight:600;font-size:14px;cursor:pointer;padding:8px 10px}
.composer .send:hover{color:#00376b}
.composer .heart{border:0;background:none;cursor:pointer;font-size:22px;padding:4px 8px;line-height:1}
.composer .emo{color:var(--text)}
.composer[hidden]{display:none}
.composer [hidden]{display:none!important}
.emoji-pop{position:absolute;left:20px;bottom:78px;width:min(320px,calc(100% - 40px));background:var(--panel);border:1px solid var(--line);border-radius:16px;box-shadow:0 8px 30px rgba(0,0,0,.18);padding:10px;display:grid;grid-template-columns:repeat(8,1fr);gap:2px;z-index:10}
.emoji-pop[hidden]{display:none}
.emoji-pop button{border:0;background:none;font-size:22px;padding:5px;border-radius:8px;cursor:pointer;line-height:1}
.emoji-pop button:hover{background:var(--soft)}

/* ---- incoming call ---- */
#incoming{position:fixed;left:50%;top:16px;transform:translateX(-50%);width:calc(100vw - 24px);max-width:440px;justify-content:space-between;z-index:50;background:#111c32;color:#fff;padding:12px 16px;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.35);display:flex;gap:12px;align-items:center;font-size:14px;font-weight:600}
#incoming[hidden]{display:none}
#incoming a,#incoming button{border:0;border-radius:8px;padding:7px 14px;font:inherit;font-weight:600;cursor:pointer;text-decoration:none;color:#fff}
#incoming a{background:#22c55e}#incoming button{background:var(--danger)}

/* ---- mobile: one pane at a time ---- */
@media(max-width:1000px){.ig{grid-template-columns:320px 1fr}}
@media(max-width:760px){
  .ig{grid-template-columns:1fr;border:0}
  .chat{display:none}
  .ig.open .inbox{display:none}
  .ig.open .chat{display:flex}
  .mback{display:grid}
  .col{max-width:80%}
  .editbar{margin:0 12px}
  .stamp{display:none}
  .composer{margin:8px 12px calc(12px + env(safe-area-inset-bottom,0px))}
  .chat-head{padding:10px 12px}
  .msgs{padding:12px 12px 8px}
  .emoji-pop{left:12px;bottom:calc(70px + env(safe-area-inset-bottom,0px))}
}
</style>
</head>
<body>
<div id="incoming" hidden></div>
<div id="msgMenu" hidden></div>
<div class="ig" id="ig">
  <aside class="inbox">
    <div class="inbox-top">
      <a class="back" href="<?= e($back) ?>" title="Back to dashboard"><svg class="i" viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></a>
      <h1><?= e($me['full_name'] ?? 'Messages') ?></h1>
    </div>
    <div class="search">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
      <input id="q" placeholder="Search" autocomplete="off">
    </div>
    <div class="inbox-label">Messages</div>
    <div class="convos" id="convos"><div class="none">Loading…</div></div>
  </aside>

  <section class="chat">
    <div class="chat-head" id="head" hidden>
      <button class="ibtn mback" id="mback" aria-label="Back"><svg class="i" viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></button>
      <div class="avatar" id="h-av"></div>
      <div class="who"><span id="h-name"></span><small id="h-sub">Connection</small></div>
      <a class="ibtn" id="audio" title="Audio call" href="#"><svg class="i" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg></a>
      <a class="ibtn" id="video" title="Video call" href="#"><svg class="i" viewBox="0 0 24 24"><rect x="2" y="6" width="13" height="12" rx="3"/><path d="M15 10l7-4v12l-7-4"/></svg></a>
    </div>

    <div class="msgs" id="msgs">
      <div class="empty-chat">
        <div class="ring"><svg viewBox="0 0 24 24"><path d="M22 3L9.5 14.5M22 3l-7 18-5.5-6.5L3 9z"/></svg></div>
        <h2>Your messages</h2>
        <p>Chat or call people you are connected with.</p>
      </div>
    </div>

    <div class="emoji-pop" id="emojiPop" hidden></div>
    <div class="editbar" id="editbar" hidden><span>Editing message</span><button type="button" class="ibtn" id="editcancel" title="Cancel">&#10005;</button></div>
    <form class="composer" id="form" hidden autocomplete="off">
      <button type="button" class="ibtn emo" id="emo" title="Emoji"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8.5 14c.8 1.3 2 2 3.5 2s2.7-.7 3.5-2"/><circle cx="9" cy="10" r=".6" fill="currentColor"/><circle cx="15" cy="10" r=".6" fill="currentColor"/></svg></button>
      <textarea id="input" rows="1" placeholder="Message..." maxlength="4000"></textarea>
      <button type="button" class="heart" id="heart" title="Send a heart">&#10084;&#65039;</button>
      <button class="send" id="send" hidden>Send</button>
    </form>
  </section>
</div>

<script>
const ME = <?= $uid ?>;
const $ = id => document.getElementById(id);
const ig=$('ig'), convosEl=$('convos'), msgsEl=$('msgs'), input=$('input'), form=$('form'), pop=$('emojiPop');
let contacts=[], selected=Number(new URLSearchParams(location.search).get('with')||0), lastSig='', filter='', editing=0;

const COLORS=[['#f09433','#bc1888'],['#7c3aed','#3797f0'],['#16a34a','#0ea5e9'],['#ef4444','#f59e0b'],['#0ea5e9','#6366f1'],['#ec4899','#8b5cf6']];
function avatar(el,id,name){const c=COLORS[id%COLORS.length];el.style.background='linear-gradient(135deg,'+c[0]+','+c[1]+')';el.textContent=(name||'?').trim().charAt(0).toUpperCase()}
function parse(ts){return new Date(String(ts).replace(' ','T'))}
function hm(d){return d.toLocaleTimeString([], {hour:'numeric',minute:'2-digit'})}
function short(ts){if(!ts)return '';const d=parse(ts),n=new Date(),days=Math.floor((new Date(n.getFullYear(),n.getMonth(),n.getDate())-new Date(d.getFullYear(),d.getMonth(),d.getDate()))/864e5);
  if(days<=0)return hm(d);if(days<7)return d.toLocaleDateString([], {weekday:'short'});return d.toLocaleDateString([], {day:'numeric',month:'short'})}
function dayLabel(d){const n=new Date(),a=new Date(n.getFullYear(),n.getMonth(),n.getDate()),b=new Date(d.getFullYear(),d.getMonth(),d.getDate()),diff=Math.round((a-b)/864e5);
  if(diff===0)return 'Today';if(diff===1)return 'Yesterday';return d.toLocaleDateString([], {weekday:'long',day:'numeric',month:'long',year:d.getFullYear()===n.getFullYear()?undefined:'numeric'})}
async function api(url,opts){const r=await fetch(url,opts);return r.json()}
const isEmoji = t => /^(\p{Extended_Pictographic}|\u200d|\ufe0f|\s){1,6}$/u.test(t) && /\p{Extended_Pictographic}/u.test(t);

/* ---------- inbox ---------- */
async function loadContacts(){
  try{const list=await api('messages_api.php?action=contacts'); if(Array.isArray(list)){contacts=list;renderContacts()}}catch(e){}
}
function renderContacts(){
  const q=filter.toLowerCase(), shown=contacts.filter(c=>c.full_name.toLowerCase().includes(q));
  convosEl.innerHTML='';
  if(!contacts.length){convosEl.innerHTML='<div class="none">No connections yet.<br>Connect with someone first to start chatting.</div>';return}
  if(!shown.length){convosEl.innerHTML='<div class="none">No results.</div>';return}
  shown.forEach(c=>{
    const id=Number(c.user_id), unread=Number(c.unread)||0;
    const b=document.createElement('button');b.className='convo'+(id===selected?' sel':'')+(unread&&id!==selected?' unread':'');
    const rw=document.createElement('div');rw.className='ring-wrap';
    const inn=document.createElement('div');inn.className='in';
    const av=document.createElement('div');av.className='avatar';avatar(av,id,c.full_name);
    inn.append(av);rw.append(inn);
    const m=document.createElement('div');m.className='cmeta';
    const n=document.createElement('div');n.className='cname';n.textContent=c.full_name;
    const s=document.createElement('div');s.className='csub';
    s.textContent=c.last_message?((Number(c.last_sender)===ME?'You: ':'')+c.last_message+' · '+short(c.last_at)):'Tap to start chatting';
    m.append(n,s);b.append(rw,m);
    if(unread&&id!==selected){const d=document.createElement('span');d.className='dot';d.title=unread+' unread';b.append(d)}
    b.onclick=()=>openChat(id);
    convosEl.append(b);
  });
}
$('q').oninput=e=>{filter=e.target.value;renderContacts()};

/* ---------- chat ---------- */
function openChat(id){
  selected=id;lastSig='';ig.classList.add('open');pop.hidden=true;editing=0;$('editbar').hidden=true;
  const c=contacts.find(c=>Number(c.user_id)===id); if(!c)return;
  c.unread=0;renderContacts();
  $('head').hidden=false;form.hidden=false;
  avatar($('h-av'),id,c.full_name);$('h-name').textContent=c.full_name;
  $('audio').href='calls.php?with='+id+'&type=audio';$('video').href='calls.php?with='+id+'&type=video';
  history.replaceState(null,'','?with='+id);
  msgsEl.innerHTML='';loadMessages(true);input.focus();
}
$('mback').onclick=()=>{ig.classList.remove('open');selected=0;history.replaceState(null,'','messages.php');renderContacts()};

function introBlock(id,c){
  const w=document.createElement('div');w.className='intro';
  const av=document.createElement('div');av.className='avatar';avatar(av,Number(id),c.full_name);
  const b=document.createElement('b');b.textContent=c.full_name;
  const s=document.createElement('span');s.textContent='Alumni Connect · Connection';
  w.append(av,b,s);return w;
}

async function loadMessages(force){
  if(!selected)return;
  const id=selected; let msgs;
  try{msgs=await api('messages_api.php?action=fetch&with='+id)}catch(e){return}
  if(id!==selected||!Array.isArray(msgs))return;
  const last=msgs[msgs.length-1];
  const sig=msgs.map(m=>m.message_id+(m.edited_at||'')).join(',')+':'+(last?last.is_read:'');
  if(!force&&sig===lastSig)return; lastSig=sig;
  const nearBottom=msgsEl.scrollHeight-msgsEl.scrollTop-msgsEl.clientHeight<120;
  const c=contacts.find(c=>Number(c.user_id)===id)||{full_name:'?'};
  msgsEl.innerHTML='';
  if(!msgs.length){
    msgsEl.append(introBlock(id,c));
    const e=document.createElement('div');e.className='empty-chat';
    const h=document.createElement('h2');h.textContent='Say hi 👋';
    const p=document.createElement('p');p.textContent='Send the first message to '+c.full_name+'.';
    e.append(h,p);msgsEl.append(e);return;
  }
  msgsEl.append(introBlock(id,c));
  let prev=null,prevDay='',lastMine=null;
  msgs.forEach((m,i)=>{
    const d=parse(m.created_at),dl=dayLabel(d),mine=Number(m.sender_id)===ME;
    if(dl!==prevDay){const s=document.createElement('div');s.className='day';s.textContent=dl+' · '+hm(d);msgsEl.append(s);prevDay=dl;prev=null}
    const cont=prev&&prev.mine===mine&&(d-prev.d)<5*60e3;
    const next=msgs[i+1], endOfGroup=!next||(Number(next.sender_id)===ME)!==mine||(parse(next.created_at)-d)>=5*60e3;
    const row=document.createElement('div');row.className='row '+(mine?'me':'them')+(cont?' cont':'');
    if(!mine){ if(endOfGroup){const av=document.createElement('div');av.className='avatar';avatar(av,Number(id),c.full_name);row.append(av)}else{const g=document.createElement('div');g.className='gap';row.append(g)} }
    const big=isEmoji(m.message_text);
    const b=document.createElement('div');b.className='bub'+(big?' big':'')+(cont?' c':'')+(endOfGroup?'':' n');
    b.textContent=m.message_text;
    const col=document.createElement('div');col.className='col';col.append(b);
    if(m.edited_at){const ed=document.createElement('span');ed.className='edited';ed.textContent='Edited';col.append(ed)}
    const st=document.createElement('span');st.className='stamp';st.textContent=hm(d);
    if(mine){
      const mb=document.createElement('button');mb.type='button';mb.className='more';mb.title='More';
      mb.innerHTML='<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>';
      mb.onclick=e=>{e.stopPropagation();openMenu(m,mb)};
      row.append(mb,st,col);
    }else row.append(col,st);
    msgsEl.append(row);prev={mine,d};if(mine)lastMine=m;
  });
  if(lastMine&&lastMine===msgs[msgs.length-1]){const s=document.createElement('div');s.className='seen';s.textContent=Number(lastMine.is_read)?'Seen':'Sent';msgsEl.append(s)}
  if(force||nearBottom)msgsEl.scrollTop=msgsEl.scrollHeight;
}

/* ---------- emoji picker ---------- */
['😀','😂','🥹','😍','😘','😎','🤔','😭','🙏','👍','👏','🙌','🔥','❤️','💯','🎉','✨','😅','😊','🤝','💪','👋','😴','🥳'].forEach(em=>{
  const b=document.createElement('button');b.type='button';b.textContent=em;
  b.onclick=()=>{const s=input.selectionStart??input.value.length,e=input.selectionEnd??s;input.value=input.value.slice(0,s)+em+input.value.slice(e);input.focus();input.selectionStart=input.selectionEnd=s+em.length;syncComposer()};
  pop.append(b);
});
$('emo').onclick=e=>{e.stopPropagation();pop.hidden=!pop.hidden};
document.addEventListener('click',e=>{if(!pop.hidden&&!pop.contains(e.target))pop.hidden=true});

/* ---------- send ---------- */
function syncComposer(){const has=input.value.trim()!=='';$('send').hidden=!has;$('heart').hidden=has;input.style.height='auto';input.style.height=Math.min(input.scrollHeight,110)+'px'}
input.addEventListener('input',syncComposer);
input.addEventListener('keydown',e=>{if(e.key==='Escape'&&editing)cancelEdit();if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();form.requestSubmit()}});
async function sendText(text){
  if(!selected||!text.trim())return;
  const d=new FormData();d.append('action','send');d.append('with',selected);d.append('message',text);
  const res=await api('messages_api.php',{method:'POST',body:d});
  if(res.ok){await loadMessages(true);loadContacts()}else alert(res.error||'Could not send.');
}
form.onsubmit=async e=>{e.preventDefault();pop.hidden=true;const t=input.value;
  if(editing){
    if(!t.trim())return;
    const id=editing;input.value='';editing=0;$('editbar').hidden=true;syncComposer();
    const d=new FormData();d.append('action','edit');d.append('message_id',id);d.append('message',t);
    const res=await api('messages_api.php',{method:'POST',body:d});
    if(res.ok){await loadMessages(true);loadContacts()}else alert(res.error||'Could not edit.');
    return;
  }
  input.value='';syncComposer();await sendText(t)};
/* ---------- edit / unsend ---------- */
const menu=$('msgMenu');
function openMenu(m,btn){
  const r=btn.getBoundingClientRect();menu.innerHTML='';
  const ed=document.createElement('button');ed.textContent='Edit';ed.onclick=()=>{menu.hidden=true;startEdit(m)};
  const del=document.createElement('button');del.className='del';del.textContent='Unsend';del.onclick=()=>{menu.hidden=true;deleteMsg(m)};
  menu.append(ed,del);menu.hidden=false;
  menu.style.top=Math.max(8,Math.min(r.bottom+4,innerHeight-menu.offsetHeight-8))+'px';
  menu.style.left=Math.max(8,r.right-menu.offsetWidth)+'px';
}
document.addEventListener('click',()=>{menu.hidden=true});
function startEdit(m){editing=Number(m.message_id);input.value=m.message_text;$('editbar').hidden=false;pop.hidden=true;syncComposer();input.focus()}
function cancelEdit(){editing=0;input.value='';$('editbar').hidden=true;syncComposer()}
$('editcancel').onclick=cancelEdit;
async function deleteMsg(m){
  if(!confirm('Unsend this message? It will be removed for both of you.'))return;
  const d=new FormData();d.append('action','delete');d.append('message_id',m.message_id);
  const res=await api('messages_api.php',{method:'POST',body:d});
  if(res.ok){if(editing===Number(m.message_id))cancelEdit();await loadMessages(true);loadContacts()}else alert(res.error||'Could not unsend.');
}
$('heart').onclick=()=>sendText('❤️');
syncComposer();

/* ---------- incoming calls ---------- */
async function incoming(){
  try{
    const data=await api('calls_api.php?action=incoming'),n=$('incoming');
    if(Array.isArray(data)&&data.length){
      const c=data[0];n.hidden=false;n.textContent='';
      const t=document.createElement('span');t.textContent='Incoming '+c.call_type+' call from '+c.caller_name;
      const a=document.createElement('a');a.href='calls.php?call_id='+Number(c.call_id)+'&role=callee';a.textContent='Answer';
      const x=document.createElement('button');x.type='button';x.textContent='Decline';
      x.onclick=async()=>{const f=new FormData();f.append('action','reject');f.append('call_id',c.call_id);await api('calls_api.php',{method:'POST',body:f});incoming()};
      n.append(t,a,x);
    }else n.hidden=true;
  }catch(e){}
}

/* ---------- boot ---------- */
(async()=>{await loadContacts();if(selected&&contacts.some(c=>Number(c.user_id)===selected))openChat(selected);else selected=0;
  setInterval(()=>{loadMessages(false)},2000);setInterval(loadContacts,4000);setInterval(incoming,3000);incoming()})();
</script>
</body>
</html>