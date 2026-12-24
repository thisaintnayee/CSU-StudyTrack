<?php

session_start();

require_once __DIR__ . "/config/database.php";

date_default_timezone_set("Asia/Manila");

/* ==========================================
   CHECK USER LOGIN
========================================== */

if (!isset($_SESSION["user_id"])) {

    header("Location: index.php");
    exit();

}

$user_id = (int) $_SESSION["user_id"];

/* ==========================================
   GET USER INFORMATION
========================================== */

$stmt = $conn->prepare(
    "SELECT
        full_name,
        username,
        email,
        role,
        created_at

     FROM users

     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();

/* CHECK IF USER EXISTS */

if (!$user) {

    header("Location: logout.php");
    exit();

}

/* ==========================================
   ESCAPE HTML
========================================== */

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

/* ==========================================
   USER INFORMATION
========================================== */

$full_name = $user["full_name"];

$username = $user["username"];

$email = $user["email"];

$role = ucfirst($user["role"] ?? "student");

$initial = strtoupper(
    function_exists("mb_substr") ? mb_substr(trim($full_name), 0, 1, "UTF-8") : substr(trim($full_name), 0, 1)
);

$member_since = !empty($user["created_at"])
    ? date("F j, Y", strtotime($user["created_at"]))
    : "Not available";

/* UPDATE SESSION INFORMATION */

$_SESSION["full_name"] = $full_name;

$_SESSION["username"] = $username;

$_SESSION["email"] = $email;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Profile | CSU StudyTrack</title>

    <link
        rel="icon"
        type="image/png"
        href="logo.png.png"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="account.css?v=<?= is_file(__DIR__ . '/account.css') ? filemtime(__DIR__ . '/account.css') : 1 ?>"
    >

<style id="st-photo-style">
.topbar .profile-button {
 display:inline-flex!important;align-items:center!important;justify-content:center;gap:15px!important;
 padding:10px 20px!important;box-sizing:border-box!important;height:66px!important;
 border:1px solid #ffffffc9!important;border-radius:40px!important;background:#ffffffc4!important;
 color:#193e30!important;font:700 16px/1.3 "Segoe UI",sans-serif!important;
 box-shadow:0 6px 18px #244b3010;cursor:pointer
}
.topbar .profile-button:hover{background:#fffffff0!important}
.topbar .profile-button .st-small {
 display:inline-grid!important;place-items:center!important;box-sizing:border-box!important;
 width:44px!important;height:44px!important;flex:0 0 44px!important;border-radius:50%!important;
 padding:0!important;margin:0!important;color:#183f32!important;font:800 18px/1 "Segoe UI",sans-serif!important;
 background:linear-gradient(135deg,#e9fff4,#abd6c0)!important;overflow:hidden
}
.topbar .profile-button .st-small+span {max-width:min(200px,24vw);overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.account-avatar.st-has-photo,.edit-account-avatar.st-has-photo{min-width:86px;min-height:86px;aspect-ratio:1/1}
.st-has-photo{color:transparent!important;background-size:cover!important;background-position:center!important;border-radius:50%!important}
.st-photo-open,#st-photo button{font:650 14px/1.25 "Segoe UI",sans-serif;border:0;border-radius:24px;padding:11px 18px;cursor:pointer;letter-spacing:normal}
.st-photo-open{display:flex;align-items:center;gap:8px;margin:14px auto 16px;color:#174b37;background:#e0f5e9;box-shadow:0 2px 8px #12472716}
.st-photo-open:hover{background:#c4e9d6}
#st-photo{box-sizing:border-box;margin:auto;position:fixed;inset:0;width:min(410px,94vw);max-height:94dvh;overflow:auto;padding:28px;border:1px solid white;border-radius:28px;background:linear-gradient(155deg,#fffef6,#e4f6ec);box-shadow:0 24px 90px #102e2755;text-align:center;color:#173c30;font:15px/1.45 "Segoe UI",sans-serif}
#st-photo:not([open]),#st-photo [hidden]{display:none!important}
#st-photo::backdrop{background:#0b302b87;backdrop-filter:blur(5px)}
#st-photo h2{font-size:25px;margin:0 0 5px;color:#173c30}
#st-photo p{font-size:14px;color:#436453;margin:6px 0 14px}
#st-photo canvas{display:block;width:min(210px,56vw);height:auto;aspect-ratio:1;margin:20px auto;border-radius:50%;box-shadow:0 0 0 5px white,0 8px 20px #22453324;touch-action:none}
#st-photo button{background:#d9eee3;color:#174931;margin:4px}
#st-photo button[data-save]{background:#216647;color:white}
#st-photo button[data-remove]{background:transparent;color:#973834}
#st-photo button:disabled{opacity:.48;cursor:default}
#st-photo label{display:flex;gap:12px;align-items:center;justify-content:center;margin:10px 0}
#st-photo input[type=range]{width:60%;accent-color:#216647;padding:0}
#st-photo [role=status]{font-size:14px;margin:10px auto;color:#943b2a}
#st-photo footer{display:flex;justify-content:center;gap:8px;border-top:1px solid #173c3020;padding-top:14px;margin-top:12px}
@media(max-width:650px){.topbar .profile-button{height:50px!important;padding:5px 10px!important;gap:7px!important}.topbar .profile-button .st-small{width:36px!important;height:36px!important;flex-basis:36px!important}.topbar .profile-button .st-small+span{display:none!important}}

.account-body > #st-change { position:relative;z-index:2;display:flex!important;align-items:center;justify-content:center;min-height:40px;max-width:100%;margin:12px auto 15px;cursor:pointer; }
.account-body > #st-change:focus-visible {outline:3px solid #277453;outline-offset:3px}
#st-photo [role=status]{overflow-wrap:anywhere}
</style>
</head>

<body class="account-page profile-page">

    <!-- =====================================
         SHARED SIDEBAR
    ====================================== -->

    <?php require __DIR__ . "/sidebar.php"; ?>

    <!-- =====================================
         MAIN WORKSPACE
    ====================================== -->

    <div class="workspace">

        <!-- =================================
             TOPBAR
        ================================== -->

        <header class="topbar">

            <div class="topbar-title">

                <div class="eyebrow">

                    YOUR ACCOUNT

                </div>

                <h2>My profile</h2>

            </div>

            <!-- =============================
                 PROFILE DROPDOWN
            ============================== -->

            <div class="profile-menu">

                <button
                    type="button"
                    class="profile-button"
                    id="profileButton"
                    aria-expanded="false"
                    aria-controls="profileDropdown"
                >

                    <span class="avatar st-small">

                        <?= e($initial) ?>

                    </span>

                    <span class="profile-name">

                        <?= e($full_name) ?>

                    </span>

                    <i class="fa-solid fa-chevron-down"></i>

                </button>

                <div
                    class="profile-dropdown"
                    id="profileDropdown"
                >

                    <a
                        href="profile.php"
                        class="active"
                        aria-current="page"
                    >

                        <i class="fa-regular fa-user"></i>

                        My profile

                    </a>

                    <a href="edit_profile.php">

                        <i class="fa-solid fa-user-pen"></i>

                        Edit profile

                    </a>

                    <a href="change_password.php">

                        <i class="fa-solid fa-lock"></i>

                        Change password

                    </a>

                    <hr>

                    <a
                        href="logout.php"
                        class="logout-link"
                    >

                        <i class="fa-solid fa-right-from-bracket"></i>

                        Log out

                    </a>

                </div>

            </div>

        </header>

        <!-- =================================
             MAIN CONTENT
        ================================== -->

        <main class="content">

            <!-- PAGE HEADING -->

            <section class="heading account-heading">

                <div class="eyebrow green">

                    PERSONAL SPACE

                </div>

                <h1>My profile</h1>

                <p>

                    View and manage your personal
                    account information.

                </p>

            </section>

            <!-- SUCCESS MESSAGE -->

            <?php if (isset($_SESSION["success"])): ?>

                <div class="account-alert success" role="status">

                    <i class="fa-solid fa-circle-check"></i>

                    <span>

                        <?= e($_SESSION["success"]) ?>

                    </span>

                </div>

                <?php unset($_SESSION["success"]); ?>

            <?php endif; ?>

            <!-- ERROR MESSAGE -->

            <?php if (isset($_SESSION["error"])): ?>

                <div class="account-alert error" role="alert">

                    <i class="fa-solid fa-circle-exclamation"></i>

                    <span>

                        <?= e($_SESSION["error"]) ?>

                    </span>

                </div>

                <?php unset($_SESSION["error"]); ?>

            <?php endif; ?>

            <!-- =================================
                 PROFILE GRID
            ================================== -->

            <div class="account-container">

                <!-- =============================
                     PROFILE IDENTITY CARD
                ============================== -->

                <section class="card account-card">

                    <div class="account-cover">

                        <div class="cover-orb cover-orb-one"></div>

                        <div class="cover-orb cover-orb-two"></div>

                        <div class="cover-brand">

                            <img
                                src="logo.png.png"
                                alt="CSU Logo"
                            >

                            <span>CSU STUDYTRACK</span>

                        </div>

                    </div>

                    <div class="account-body">

                        <div class="account-avatar">

                            <?= e($initial) ?>

                        </div>

                        <button id="st-change" type="button" class="st-photo-open" aria-haspopup="dialog">
                            <i class="fa-solid fa-camera" aria-hidden="true"></i> Change photo
                        </button>
                        <noscript>Enable JavaScript to edit your picture.</noscript>
                        <div class="account-identity">

                            <h2>

                                <?= e($full_name) ?>

                            </h2>

                            <p>

                                @<?= e($username) ?>

                            </p>

                            <span class="account-role">

                                <i class="fa-solid fa-graduation-cap"></i>

                                <?= e($role) ?> account

                            </span>

                        </div>

                        <div class="account-divider"></div>

                        <div class="account-member">

                            <i class="fa-regular fa-calendar"></i>

                            <div>

                                <small>Member since</small>

                                <p>

                                    <?= e($member_since) ?>

                                </p>

                            </div>

                        </div>

                        <a
                            href="edit_profile.php"
                            class="account-button primary"
                        >

                            <i class="fa-solid fa-user-pen"></i>

                            Edit profile

                        </a>

                    </div>

                </section>

                <!-- =============================
                     PERSONAL INFORMATION CARD
                ============================== -->

                <section class="card account-information">

                    <div class="information-header">

                        <div>

                            <div class="eyebrow green">

                                ACCOUNT DETAILS

                            </div>

                            <h2>Personal information</h2>

                            <p>

                                Your registered account details.

                            </p>

                        </div>

                        <div class="information-icon">

                            <i class="fa-regular fa-id-card"></i>

                        </div>

                    </div>

                    <!-- FULL NAME -->

                    <div class="account-detail">

                        <div class="account-icon">

                            <i class="fa-regular fa-user"></i>

                        </div>

                        <div class="detail-text">

                            <small>Full name</small>

                            <h3>

                                <?= e($full_name) ?>

                            </h3>

                        </div>

                    </div>

                    <!-- USERNAME -->

                    <div class="account-detail">

                        <div class="account-icon">

                            <i class="fa-solid fa-at"></i>

                        </div>

                        <div class="detail-text">

                            <small>Username</small>

                            <h3>

                                <?= e($username) ?>

                            </h3>

                        </div>

                    </div>

                    <!-- EMAIL ADDRESS -->

                    <div class="account-detail">

                        <div class="account-icon">

                            <i class="fa-regular fa-envelope"></i>

                        </div>

                        <div class="detail-text">

                            <small>Email address</small>

                            <h3>

                                <?= e($email) ?>

                            </h3>

                        </div>

                    </div>

                    <!-- ACCOUNT ROLE -->

                    <div class="account-detail">

                        <div class="account-icon">

                            <i class="fa-solid fa-graduation-cap"></i>

                        </div>

                        <div class="detail-text">

                            <small>Account type</small>

                            <h3>

                                <?= e($role) ?>

                            </h3>

                        </div>

                    </div>

                    <div class="account-divider"></div>

                    <!-- ACCOUNT SECURITY -->

                    <div class="account-security">

                        <div class="security-icon">

                            <i class="fa-solid fa-shield-halved"></i>

                        </div>

                        <div class="security-text">

                            <h3>Account security</h3>

                            <p>

                                Keep your account secure by
                                managing your password.

                            </p>

                        </div>

                    </div>

                    <div class="account-actions">

                        <a
                            href="change_password.php"
                            class="account-button secondary"
                        >

                            <i class="fa-solid fa-lock"></i>

                            Change password

                        </a>

                    </div>

                </section>

            </div>

        </main>

    </div>

    <!-- PROFILE DROPDOWN SCRIPT -->

    <script>
(() => {
'use strict';
const nodes = [...document.querySelectorAll('.profile-button .avatar,.profile-avatar,.account-avatar,.edit-account-avatar')];
const card = document.querySelector('.account-avatar,.edit-account-avatar');
const initial = (card || nodes[0])?.textContent.trim().slice(0,1) || '?';
for(const n of nodes){
 if(n.closest('.profile-button')){
  n.classList.add('st-small');
  n.closest('button')?.setAttribute('aria-label','Account menu, '+n.closest('button').textContent.trim().replace(/\s+/g,' '));
 }
}
let saved=null, token='', opener, dialog, busy=false, loadError='';
function paint(data){
 token=data.token;
 saved=data.photo?'data:image/jpeg;base64,'+data.photo:null;
 for(const n of nodes){
  if(!n.dataset.stInitial)n.dataset.stInitial=n.textContent.trim();
  n.classList.toggle('st-has-photo',!!saved);
  n.textContent=saved?'':n.dataset.stInitial;
  if(saved){
   n.style.setProperty('background-image','url("'+saved+'")','important');
   n.style.setProperty('background-size','cover','important');
   n.style.setProperty('background-position','center','important');
  }else for(const k of ['background-image','background-size','background-position']) n.style.removeProperty(k);
 }
}
async function request(body){
 const controller=new AbortController();
 const timeout=setTimeout(()=>controller.abort(),15000);
 let r;
 try{
  r=await fetch('avatar.php',{method:body?'POST':'GET',body,cache:'no-store',credentials:'same-origin',signal:controller.signal});
 } catch { throw Error('Photo service unavailable. Reload and try again.'); }
 finally{clearTimeout(timeout)}
 const data=await r.json().catch(()=>({error:'Could not load avatar.php. Check the upload and reload.'}));
 if(!r.ok||!data.token)throw Error(data.error||'Could not update the photo.');
 paint(data);
}
const ready=request().catch(e=>{loadError=e.message});
opener=document.getElementById('st-change');
dialog=document.createElement('dialog');
dialog.id='st-photo';dialog.setAttribute('aria-labelledby','st-photo-title');
dialog.innerHTML=`<h2 id="st-photo-title">Profile picture</h2>
<p>Choose a JPG, PNG or WebP up to 5 MB.</p>
<canvas width="384" height="384" aria-label="Circular photo preview"></canvas>
<input type="file" accept="image/jpeg,image/png,image/webp" hidden>
<div data-tools hidden><label>Zoom <input type="range" min="1" max="3" step=".05" value="1"></label>
<p>Drag the photo or use the arrow keys to position it.</p></div>
<button type="button" data-pick>Choose photo</button><button type="button" data-remove>Remove</button>
<div role="status" aria-live="polite"></div>
<footer><button type="button" data-cancel>Cancel</button><button type="button" data-save disabled>Save photo</button></footer>`;
document.body.append(dialog);
const find=s=>dialog.querySelector(s), canvas=find('canvas'), g=canvas.getContext('2d');
const file=find('[type=file]'),zoom=find('[type=range]'),save=find('[data-save]'),remove=find('[data-remove]'),status=find('[role=status]'),tools=find('[data-tools]');
let img=null,x=0,y=0,drag=null,editing=false,version=0;
function draw(){
 g.fillStyle='#cbead9';g.fillRect(0,0,384,384);
 if(!img){g.fillStyle='#194532';g.textAlign='center';g.textBaseline='middle';g.font='bold 150px sans-serif';g.fillText(initial,192,192);return}
 const scale=384/Math.min(img.width,img.height)*Number(zoom.value);
 const w=img.width*scale,h=img.height*scale;
 x=Math.max((384-w)/2,Math.min((w-384)/2,x));y=Math.max((384-h)/2,Math.min((h-384)/2,y));
 g.drawImage(img,(384-w)/2+x,(384-h)/2+y,w,h);
}
async function preview(src,edit){
 const id=++version;
 editing=false;save.disabled=true;tools.hidden=true;canvas.tabIndex=-1;canvas.style.cursor='default';
 img=null;x=y=0;zoom.value='1';draw();
 if(!src)return;
 const image=new Image();image.src=src;
 try{
  await image.decode();if(id!==version)return;
  if(image.naturalWidth*image.naturalHeight>32000000)throw Error();
  img=image;editing=edit;tools.hidden=!edit;save.disabled=!edit;
  if(edit){canvas.tabIndex=0;canvas.style.cursor='grab'}
  draw();
 }catch{if(id===version)status.textContent='Choose a smaller, readable image (up to 32 megapixels).'}
}
opener.onclick=async()=>{
 dialog.showModal();status.textContent='Loading photo…';remove.hidden=true;find('[data-pick]').disabled=true;
 await ready;if(!dialog.open)return;
 status.textContent=loadError;remove.hidden=!saved;find('[data-pick]').disabled=!token;
 preview(saved,false);
};
find('[data-pick]').onclick=()=>file.click();
file.onchange=()=>{
 const f=file.files[0];file.value='';if(!f)return;
 if(!['image/png','image/jpeg','image/webp'].includes(f.type)||f.size>5242880){
  status.textContent='Choose a JPG, PNG or WebP up to 5 MB.';preview(saved,false);return
 }
 status.textContent='';const url=URL.createObjectURL(f);preview(url,true).finally(()=>URL.revokeObjectURL(url));
};
zoom.oninput=draw;
canvas.onpointerdown=e=>{if(editing){canvas.setPointerCapture(e.pointerId);drag=[e.clientX,e.clientY]}};
canvas.onlostpointercapture=()=>drag=null;
canvas.onpointermove=e=>{
 if(!drag||!editing)return;
 const k=384/canvas.clientWidth;x+=(e.clientX-drag[0])*k;y+=(e.clientY-drag[1])*k;drag=[e.clientX,e.clientY];draw();
};
dialog.onkeydown=e=>{
 if(!editing||e.target===zoom)return;
 const d={ArrowLeft:[-6,0],ArrowRight:[6,0],ArrowUp:[0,-6],ArrowDown:[0,6]}[e.key];
 if(d){e.preventDefault();x+=d[0];y+=d[1];draw()}
};
find('[data-cancel]').onclick=()=>dialog.close();
dialog.oncancel=e=>{if(busy)e.preventDefault()};
dialog.onclose=()=>{version++;img=null;drag=null;draw()};
async function update(action){
 if(busy)return;
 if(action==='remove'&&!confirm('Remove your photo and show your initial instead?'))return;
 busy=true;status.textContent='Saving…';
 const buttons=[...dialog.querySelectorAll('button')];buttons.forEach(b=>b.disabled=true);
 try{
  const form=new FormData();form.set('token',token);form.set('action',action);
  if(action==='save'){
   const photo=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',.92));
   if(!photo)throw Error('Choose another photo.');
   form.set('photo',photo,'avatar.jpg');
  }
  await request(form);dialog.close();
 }catch(e){status.textContent=e.message}
 finally{busy=false;buttons.forEach(b=>b.disabled=false);save.disabled=!editing}
}
save.onclick=()=>update('save');remove.onclick=()=>update('remove');
})();

</script>
    <script src="profile.js"></script>

</body>

</html>

<?php

$conn->close();

?>
